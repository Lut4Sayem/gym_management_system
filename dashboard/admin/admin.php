<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Admin');

$user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $age = (int) ($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a name and a valid email.';
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $error = 'Please pick a gender.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE user SET Name=?, Email=?, Age=?, Gender=?, Address=? WHERE ID=?");
            $stmt->bind_param("ssissi", $name, $email, $age, $gender, $address, $user_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['success_message'] = 'Profile updated.';
            header('Location: admin.php');
            exit();
        } catch (mysqli_sql_exception $ex) {
            $error = $ex->getCode() === 1062 ? 'That email is already used by another account.' : 'Could not update profile.';
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM user WHERE ID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Quick numbers for the dashboard.
$counts = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM member) AS members,
        (SELECT COUNT(*) FROM trainer) AS trainers,
        (SELECT COUNT(*) FROM gym_equipment) AS machines,
        (SELECT COALESCE(SUM(Quantity), 0) FROM gym_equipment) AS equipment,
        (SELECT COUNT(*) FROM receipt) AS receipts,
        (SELECT COALESCE(SUM(Amount_paid), 0) FROM receipt) AS revenue
")->fetch_assoc();

// Active = the member's latest payment for their current plan has not run out yet.
$active = (int) $conn->query("
    SELECT COUNT(*) FROM (
        SELECT u.Member_ID
        FROM uses u
        JOIN membership_plan mp ON mp.Plan_id = u.Plan_ID
        JOIN receipt r ON r.Member_id = u.Member_ID AND r.Plan_id = u.Plan_ID
        GROUP BY u.Member_ID, mp.Duration
        HAVING DATE_ADD(MAX(r.Date_of_purchase), INTERVAL mp.Duration DAY) >= CURDATE()
    ) a
")->fetch_row()[0];

$plans = $conn->query("SELECT Name, Duration, Amount FROM membership_plan ORDER BY Duration")->fetch_all(MYSQLI_ASSOC);
$equipment = $conn->query("SELECT Name, Type, Quantity, `Condition` FROM gym_equipment ORDER BY Equipment_ID LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$firstName = explode(' ', trim($admin['Name']))[0];

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

app_start('Admin Dashboard', 'Dashboard', $admin['Name']);
banner('banner-admin', 'Club overview · ' . date('l, j F Y'), 'Welcome back,', $firstName);
alerts($success, $error);
?>
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <article class="rounded-card bg-iron-red text-on-primary p-6 flex flex-col justify-between gap-3">
        <div class="flex items-center justify-between">
            <span class="font-label text-label-md uppercase">Members</span><?= icon('groups', 'text-headline-sm') ?>
        </div>
        <div>
            <p class="font-display text-display-lg tabular-nums"><?= e($counts['members']) ?></p>
            <span class="inline-flex rounded-full bg-primary-container text-on-primary-container px-2.5 py-0.5 font-label text-label-md mt-1"><?= $active ?> active · <?= $counts['members'] - $active ?> expired</span>
        </div>
    </article>
    <?php foreach ([
        ['Trainers', 'sports', $counts['trainers'], 'Shifts from 08:00 to 20:00', false],
        ['Equipment', 'fitness_center', $counts['equipment'] . ' items', 'Across ' . $counts['machines'] . ' machine types', false],
        ['Revenue', 'payments', '৳' . number_format((float) $counts['revenue']), 'From ' . $counts['receipts'] . ' receipts', true],
    ] as [$label, $ic, $value, $sub, $red]): ?>
        <article class="rounded-card bg-surface-container border border-outline p-6 flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between">
                <span class="font-label text-label-md uppercase text-on-surface-muted"><?= e($label) ?></span><?= icon($ic, 'text-iron-red text-headline-sm') ?>
            </div>
            <div>
                <p class="font-display text-display-lg tabular-nums <?= $red ? 'text-iron-red' : 'text-on-surface' ?>"><?= e($value) ?></p>
                <p class="font-body text-body-sm text-on-surface-muted pt-1"><?= e($sub) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-5 rounded-card bg-surface-container border border-outline overflow-hidden">
        <div class="px-6 py-4 border-b border-outline flex items-center justify-between">
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Membership Plans</h2>
            <a href="manage_membership_plan.php" class="font-label text-label-md text-iron-red-text hover:underline">Manage</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-high border-b border-outline">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md">Plan</th>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md">Length</th>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md text-right">Price</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline">
                    <?php foreach ($plans as $p): ?>
                        <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                            <td class="px-6 py-4 font-title text-title-md text-on-surface"><?= e($p['Name']) ?></td>
                            <td class="px-6 py-4 text-body-md text-on-surface-muted tabular-nums"><?= e($p['Duration']) ?> days</td>
                            <td class="px-6 py-4 font-label text-label-lg text-iron-red-text text-right tabular-nums">৳<?= number_format((float) $p['Amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-7 rounded-card bg-surface-container border border-outline overflow-hidden">
        <div class="px-6 py-4 border-b border-outline flex items-center justify-between">
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Equipment Inventory</h2>
            <a href="manage_equipment.php" class="font-label text-label-md text-iron-red-text hover:underline">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-high border-b border-outline">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md">Item</th>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md">Type</th>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md text-right">Qty</th>
                        <th scope="col" class="px-6 py-3 text-on-surface-muted uppercase font-label text-label-md">Condition</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline">
                    <?php foreach ($equipment as $q): $src = img(equipment_img_key($q['Name']), '../../'); ?>
                        <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                            <td class="px-6 py-3">
                                <span class="flex items-center gap-3">
                                    <?php if ($src): ?><img src="<?= e($src) ?>" alt="" class="w-11 h-11 rounded-md object-cover border border-outline shrink-0">
                                    <?php else: ?><span class="w-11 h-11 rounded-md bg-surface-container-high border border-outline inline-flex items-center justify-center shrink-0"><?= icon('fitness_center', 'text-iron-red') ?></span><?php endif; ?>
                                    <span class="font-title text-title-md text-on-surface"><?= e($q['Name']) ?></span>
                                </span>
                            </td>
                            <td class="px-6 py-3 text-body-md text-on-surface-muted"><?= e($q['Type']) ?></td>
                            <td class="px-6 py-3 text-body-md text-on-surface text-right tabular-nums"><?= e($q['Quantity']) ?></td>
                            <td class="px-6 py-3"><?= chip((string) $q['Condition']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section id="profile" class="rounded-card bg-surface-container border border-outline p-6 sm:p-8 flex flex-col gap-6 scroll-mt-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <?= avatar((int) $user_id, $admin['Name'], 'w-14 h-14') ?>
            <div>
                <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Profile</h2>
                <p class="font-body text-body-sm text-on-surface-muted"><?= e($admin['Email']) ?></p>
            </div>
        </div>
        <button type="button" class="rounded-full bg-surface-container-high hover:bg-outline border border-outline-strong px-5 py-2.5 font-label text-label-lg text-on-surface"
                onclick="toggleVisibility('profileDetails', this)"><?= $error ? 'Hide Details' : 'Show Details' ?></button>
    </div>

    <div id="profileDetails" style="display: <?= $error ? 'block' : 'none' ?>;">
        <form method="POST" class="flex flex-col gap-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <label class="flex flex-col gap-2"><span class="font-label text-label-md text-on-surface-muted">Name</span>
                    <input type="text" name="name" class="field" value="<?= e($admin['Name']) ?>" readonly required></label>
                <label class="flex flex-col gap-2"><span class="font-label text-label-md text-on-surface-muted">Email</span>
                    <input type="email" name="email" class="field" value="<?= e($admin['Email']) ?>" readonly required></label>
                <label class="flex flex-col gap-2"><span class="font-label text-label-md text-on-surface-muted">Age</span>
                    <input type="number" name="age" min="0" max="120" class="field" value="<?= e($admin['Age']) ?>" readonly></label>
                <label class="flex flex-col gap-2"><span class="font-label text-label-md text-on-surface-muted">Gender</span>
                    <select name="gender" class="field" disabled required>
                        <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                            <option value="<?= $g ?>" <?= $admin['Gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select></label>
            </div>
            <label class="flex flex-col gap-2"><span class="font-label text-label-md text-on-surface-muted">Address</span>
                <textarea name="address" rows="2" class="field" readonly><?= e($admin['Address']) ?></textarea></label>
            <div class="flex gap-3">
                <button type="button" data-role="edit" onclick="enableEdit('profileDetails')" class="rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-6 py-3 font-label text-label-lg">Edit Profile</button>
                <button type="submit" name="save" data-role="save" style="display: none;" class="rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-6 py-3 font-label text-label-lg">Save Changes</button>
            </div>
        </form>
    </div>
</section>
<?php app_end();
