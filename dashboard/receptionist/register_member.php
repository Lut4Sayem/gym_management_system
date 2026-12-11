<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $age = (int) ($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $trainer_id = (int) ($_POST['trainer_id'] ?? 0);

    if ($name === '' || $address === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please fill in name, a valid email and address.';
    } elseif ($age < 12 || $age > 120) {
        $error = 'Age must be between 12 and 120.';
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $error = 'Please pick a gender.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $conn->begin_transaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO user (Name, Email, Age, Gender, Address, Password, User_type) VALUES (?, ?, ?, ?, ?, ?, 'Member')");
            $stmt->bind_param("ssisss", $name, $email, $age, $gender, $address, $hash);
            $stmt->execute();
            $member_id = $stmt->insert_id;

            $today = date('Y-m-d');
            $stmt = $conn->prepare("INSERT INTO member (Member_ID, Date_of_joining) VALUES (?, ?)");
            $stmt->bind_param("is", $member_id, $today);
            $stmt->execute();

            if ($trainer_id > 0) {
                $stmt = $conn->prepare("INSERT INTO trains (Member_ID, Trainer_ID) VALUES (?, ?)");
                $stmt->bind_param("ii", $member_id, $trainer_id);
                $stmt->execute();
            }

            $enquiry_id = (int) ($_POST['enquiry_id'] ?? 0);
            if ($enquiry_id > 0) {
                $stmt = $conn->prepare("UPDATE enquiry SET Status = 'Joined' WHERE Enquiry_ID = ?");
                $stmt->bind_param("i", $enquiry_id);
                $stmt->execute();
            }

            $conn->commit();
            $_SESSION['success_message'] = "Member registered. Now generate their first receipt.";
            header("Location: generate_receipts.php?member_id=" . $member_id . "&plan_id=" . (int) ($_POST['plan_id'] ?? 0));
            exit();
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $error = $ex->getCode() === 1062 ? 'An account with that email already exists.' : 'Could not register member: ' . $ex->getMessage();
        }
    }
}

$trainers = $conn->query("SELECT t.Trainer_ID, u.Name FROM trainer t JOIN user u ON u.ID = t.Trainer_ID ORDER BY u.Name");
// Coming from an enquiry: start with what the visitor typed on the website.
$prefill = [];
$enquiry_id = (int) ($_POST['enquiry_id'] ?? $_GET['enquiry'] ?? 0);
if ($enquiry_id > 0) {
    $stmt = $conn->prepare("SELECT Name AS name, Email AS email, Plan_id AS plan_id FROM enquiry WHERE Enquiry_ID = ?");
    $stmt->bind_param("i", $enquiry_id);
    $stmt->execute();
    $prefill = $stmt->get_result()->fetch_assoc() ?? [];
}
$old = fn($key) => e($_POST[$key] ?? $prefill[$key] ?? '');
$trainerRows = $conn->query("SELECT t.Trainer_ID, u.Name, t.Shift_start, t.Shift_end FROM trainer t JOIN user u ON u.ID = t.Trainer_ID ORDER BY t.Shift_start, u.Name")->fetch_all(MYSQLI_ASSOC);
$planRows = $conn->query("SELECT Plan_id, Name, Duration, Amount FROM membership_plan ORDER BY Duration")->fetch_all(MYSQLI_ASSOC);
$pickedTrainer = (int) ($_POST['trainer_id'] ?? 0);
$pickedPlan = (int) ($_POST['plan_id'] ?? $prefill['plan_id'] ?? 0);

app_start('Register Member', 'Register Member', current_user_name($conn));
page_title('Front desk onboarding', 'Register', 'Member');
alerts('', $error);
// Picked cards get the red border via :has(); the radios stay real inputs for keyboard and screen readers.
$cardPick = 'cursor-pointer rounded-card bg-surface-container-high border border-outline p-4 flex has-[:checked]:border-iron-red has-[:checked]:bg-iron-red-tint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-iron-red transition-colors duration-state-change';
?>
<form method="POST" class="flex flex-col gap-6">
    <?php if ($enquiry_id > 0): ?><input type="hidden" name="enquiry_id" value="<?= $enquiry_id ?>"><?php endif; ?>
    <section class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Member Details</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Name</span>
                <input type="text" name="name" class="field" value="<?= $old('name') ?>" placeholder="e.g. Rafiqul Islam" required></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Email</span>
                <input type="email" name="email" class="field" value="<?= $old('email') ?>" placeholder="name@example.com" required></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Password</span>
                <input type="password" name="password" minlength="6" class="field" placeholder="At least 6 characters" required autocomplete="new-password"></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Age</span>
                <input type="number" name="age" min="12" max="120" class="field tabular-nums" value="<?= $old('age') ?>" required></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Gender</span>
                <select name="gender" class="field" required>
                    <option value="">Select</option>
                    <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                        <option value="<?= $g ?>" <?= ($_POST['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Address</span>
                <input type="text" name="address" class="field" value="<?= $old('address') ?>" placeholder="Banani, Dhaka" required></label>
        </div>
    </section>

    <section class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <div>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Membership Plan</h2>
            <p class="font-body text-body-sm text-on-surface-muted">Pre-fills the first receipt on the next step.</p>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($planRows as $p): ?>
                <label class="<?= $cardPick ?> flex-col gap-1">
                    <input type="radio" name="plan_id" value="<?= e($p['Plan_id']) ?>" class="sr-only" <?= $pickedPlan === (int) $p['Plan_id'] ? 'checked' : '' ?>>
                    <span class="font-headline text-headline-sm uppercase text-on-surface"><?= e($p['Name']) ?></span>
                    <span class="font-body text-body-sm text-on-surface-muted tabular-nums"><?= e($p['Duration']) ?> days</span>
                    <span class="font-display text-headline-lg text-iron-red tabular-nums">৳<?= number_format((float) $p['Amount']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <div>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Assign Trainer</h2>
            <p class="font-body text-body-sm text-on-surface-muted">Optional. You can change it later in Manage Members.</p>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            <label class="<?= $cardPick ?> flex-col items-center justify-center gap-2 text-center">
                <input type="radio" name="trainer_id" value="0" class="sr-only" <?= $pickedTrainer === 0 ? 'checked' : '' ?>>
                <span class="w-16 h-16 rounded-full bg-surface-container border border-outline inline-flex items-center justify-center"><?= icon('person_off', 'text-on-surface-muted text-headline-sm') ?></span>
                <span class="font-title text-title-md text-on-surface">No trainer</span>
            </label>
            <?php foreach ($trainerRows as $t): ?>
                <label class="<?= $cardPick ?> flex-col items-center gap-2 text-center">
                    <input type="radio" name="trainer_id" value="<?= e($t['Trainer_ID']) ?>" class="sr-only" <?= $pickedTrainer === (int) $t['Trainer_ID'] ? 'checked' : '' ?>>
                    <?= avatar((int) $t['Trainer_ID'], $t['Name'], 'w-16 h-16') ?>
                    <span class="font-title text-title-md text-on-surface"><?= e($t['Name']) ?></span>
                    <span class="font-body text-body-sm text-iron-red-text tabular-nums"><?= e(substr($t['Shift_start'], 0, 5)) ?>–<?= e(substr($t['Shift_end'], 0, 5)) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="flex flex-wrap gap-3 justify-end">
        <a href="receptionist.php" class="<?= BTN_GHOST ?> px-6 py-3">Cancel</a>
        <button type="submit" class="<?= BTN ?>"><?= icon('person_add', 'text-title-lg') ?> Register Member</button>
    </div>
</form>
<?php app_end();
