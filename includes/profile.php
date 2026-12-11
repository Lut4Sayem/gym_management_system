<?php
// "Your profile" card for admin, front desk and trainer: edit own details and change password.

// Handles the profile form when it was submitted. Returns an error message, or '' (and redirects) on success.
function profile_handle(mysqli $conn, string $redirect): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['save_profile'])) {
        return '';
    }
    $id = (int) $_SESSION['user_id'];
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $age = (int) ($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a name and a valid email.';
    }
    if ($age < 16 || $age > 100) {
        return 'Age must be between 16 and 100.';
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        return 'Please pick a gender.';
    }
    if ($new_password !== '' && strlen($new_password) < 6) {
        return 'New password must be at least 6 characters.';
    }
    try {
        $stmt = $conn->prepare("UPDATE user SET Name=?, Email=?, Age=?, Gender=?, Address=? WHERE ID=?");
        $stmt->bind_param("ssissi", $name, $email, $age, $gender, $address, $id);
        $stmt->execute();
        if ($new_password !== '') {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user SET Password=? WHERE ID=?");
            $stmt->bind_param("si", $hash, $id);
            $stmt->execute();
        }
    } catch (mysqli_sql_exception $ex) {
        return $ex->getCode() === 1062 ? 'That email is already used by another account.' : 'Could not update your profile.';
    }
    $_SESSION['success_message'] = $new_password !== '' ? 'Profile and password updated.' : 'Profile updated.';
    header('Location: ' . $redirect);
    exit();
}

function profile_user(mysqli $conn): array
{
    $stmt = $conn->prepare("SELECT * FROM user WHERE ID = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?? [];
}

// $extra: read-only facts shown above the form, e.g. ['Salary' => '৳25,000'].
function profile_section(array $u, bool $open, array $extra = []): void
{ ?>
<section id="profile" class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-6 scroll-mt-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <?= avatar((int) $u['ID'], $u['Name'], 'w-14 h-14') ?>
            <div>
                <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Profile</h2>
                <p class="font-body text-body-sm text-on-surface-muted"><?= e($u['Email']) ?></p>
            </div>
        </div>
        <button type="button" class="<?= BTN_GHOST ?>" onclick="toggleVisibility('profileDetails', this)"><?= $open ? 'Hide Details' : 'Show Details' ?></button>
    </div>
    <div id="profileDetails" style="display: <?= $open ? 'block' : 'none' ?>;">
        <?php if ($extra): ?>
            <dl class="flex flex-wrap gap-8 mb-5">
                <?php foreach ($extra as $k => $v): ?>
                    <div><dt class="font-label text-label-sm uppercase text-on-surface-muted"><?= e($k) ?></dt><dd class="font-title text-title-lg tabular-nums"><?= e($v) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
        <form method="POST" onsubmit="return confirmUpdate('profile')" class="flex flex-col gap-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Name</span>
                    <input type="text" name="name" class="field" value="<?= e($u['Name']) ?>" readonly required></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Email</span>
                    <input type="email" name="email" class="field" value="<?= e($u['Email']) ?>" readonly required></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Age</span>
                    <input type="number" name="age" min="16" max="100" class="field" value="<?= e($u['Age']) ?>" readonly required></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Gender</span>
                    <select name="gender" class="field" disabled required>
                        <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                            <option value="<?= $g ?>" <?= $u['Gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select></label>
                <label class="flex flex-col gap-1.5 sm:col-span-2"><span class="font-label text-label-md text-on-surface-muted">New password (leave blank to keep it)</span>
                    <input type="password" name="new_password" minlength="6" class="field" autocomplete="new-password" readonly></label>
            </div>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Address</span>
                <textarea name="address" rows="2" class="field" readonly><?= e($u['Address']) ?></textarea></label>
            <div class="flex gap-3">
                <button type="button" data-role="edit" onclick="enableEdit('profileDetails')" class="<?= BTN ?>"><?= icon('edit', 'text-title-lg') ?> Edit Profile</button>
                <button type="submit" name="save_profile" data-role="save" style="display: none;" class="<?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Save Changes</button>
            </div>
        </form>
    </div>
</section>
<?php }
