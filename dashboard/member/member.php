<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Member');

$user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $age = (int) ($_POST['age'] ?? 0);
    $new_password = $_POST['new_password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } elseif ($age < 12 || $age > 120) {
        $error = 'Age must be between 12 and 120.';
    } elseif ($new_password !== '' && strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE user SET Email = ?, Address = ?, Age = ? WHERE ID = ?");
            $stmt->bind_param("ssii", $email, $address, $age, $user_id);
            $stmt->execute();

            if ($new_password !== '') {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE user SET Password = ? WHERE ID = ?");
                $stmt->bind_param("si", $hash, $user_id);
                $stmt->execute();
            }
            $_SESSION['success_message'] = 'Your information was updated.';
            header('Location: member.php');
            exit();
        } catch (mysqli_sql_exception $ex) {
            $error = $ex->getCode() === 1062 ? 'That email is already used by another account.' : 'Could not update your information.';
        }
    }
}

$stmt = $conn->prepare("SELECT u.*, m.Date_of_joining FROM user u JOIN member m ON m.Member_ID = u.ID WHERE u.ID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    exit('Member record not found. Please contact the front desk.');
}

// Current plan + when it runs out (last payment for that plan + its duration).
$stmt = $conn->prepare("
    SELECT mp.Name, mp.Duration, mp.Amount,
           MAX(r.Date_of_purchase) AS Last_paid,
           DATE_ADD(MAX(r.Date_of_purchase), INTERVAL mp.Duration DAY) AS Valid_until
    FROM uses u
    JOIN membership_plan mp ON mp.Plan_id = u.Plan_ID
    LEFT JOIN receipt r ON r.Member_id = u.Member_ID AND r.Plan_id = u.Plan_ID
    WHERE u.Member_ID = ?
    GROUP BY mp.Plan_id, mp.Name, mp.Duration, mp.Amount
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$plan = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("
    SELECT t.Trainer_ID, u.Name, t.Shift_start, t.Shift_end
    FROM trains tr JOIN trainer t ON t.Trainer_ID = tr.Trainer_ID JOIN user u ON u.ID = t.Trainer_ID
    WHERE tr.Member_ID = ? LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$trainer = $stmt->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT Height, Weight, Date_of_measurement FROM body_measurement WHERE Member_ID = ? ORDER BY Date_of_measurement DESC, Measurement_ID DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$measurements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$expired = $plan && $plan['Valid_until'] && $plan['Valid_until'] < date('Y-m-d');
$latest = $measurements[0] ?? null;

app_start('My Dashboard', 'Dashboard', $user['Name']);
banner('banner-member', 'Member portal · ' . date('l, j F Y'), 'Welcome back,', explode(' ', trim($user['Name']))[0]);
alerts($success, $error);
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
    <section id="plan" class="lg:col-span-7 <?= CARD ?> p-6 sm:p-8 flex flex-col gap-6 scroll-mt-8">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Membership</h2>
            <?php if ($plan && $plan['Valid_until']): ?><?= chip($expired ? 'Expired' : 'Active') ?><?php endif; ?>
        </div>
        <?php if ($plan): ?>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="font-display text-display-lg uppercase text-on-surface"><?= e($plan['Name']) ?></p>
                    <p class="font-body text-body-md text-on-surface-muted tabular-nums"><?= e($plan['Duration']) ?> days · ৳<?= number_format((float) $plan['Amount']) ?></p>
                </div>
                <?php if ($expired): ?>
                    <p class="rounded-full bg-iron-red-tint text-iron-red-text px-4 py-2 font-label text-label-md flex items-center gap-2"><?= icon('error', 'text-body-lg') ?> Expired, renew at the front desk</p>
                <?php endif; ?>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-5 border-t border-outline">
                <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Last payment</dt><dd class="font-title text-title-lg tabular-nums"><?= $plan['Last_paid'] ? e(date('j M Y', strtotime($plan['Last_paid']))) : 'No receipt on file' ?></dd></div>
                <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Valid until</dt><dd class="font-title text-title-lg tabular-nums <?= $expired ? 'text-iron-red-text' : '' ?>"><?= $plan['Valid_until'] ? e(date('j M Y', strtotime($plan['Valid_until']))) : '—' ?></dd></div>
                <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Member since</dt><dd class="font-title text-title-lg tabular-nums"><?= e(date('j M Y', strtotime($user['Date_of_joining']))) ?></dd></div>
            </dl>
        <?php else: ?>
            <p class="font-body text-body-md text-on-surface-muted">You don't have a membership plan yet. Visit the front desk to sign up.</p>
        <?php endif; ?>
    </section>

    <section class="lg:col-span-5 relative rounded-card overflow-hidden border border-outline bg-surface-container min-h-[260px] flex flex-col justify-end p-6">
        <?php $tsrc = $trainer ? img('user-' . $trainer['Trainer_ID'], '../../') : null;
        if ($tsrc): ?>
            <img src="<?= e($tsrc) ?>" alt="" class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/60 to-transparent"></div>
        <?php endif; ?>
        <div class="relative z-10 flex flex-col gap-1">
            <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text">Your trainer</p>
            <?php if ($trainer): ?>
                <h2 class="font-display text-headline-lg uppercase text-on-surface"><?= e($trainer['Name']) ?></h2>
                <p class="font-body text-body-md text-on-surface-muted tabular-nums flex items-center gap-1.5"><?= icon('schedule', 'text-iron-red text-body-lg') ?> <?= e(substr($trainer['Shift_start'], 0, 5)) ?>–<?= e(substr($trainer['Shift_end'], 0, 5)) ?></p>
            <?php else: ?>
                <h2 class="font-display text-headline-lg uppercase text-on-surface">Not assigned yet</h2>
                <p class="font-body text-body-md text-on-surface-muted">Ask the front desk to pair you with a coach.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<section id="progress" class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-6 scroll-mt-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Progress</h2>
        <dl class="flex gap-8">
            <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Weight</dt><dd class="font-display text-headline-lg tabular-nums"><?= $latest ? e((float) $latest['Weight']) . ' kg' : '—' ?></dd></div>
            <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">BMI</dt><dd class="font-display text-headline-lg tabular-nums text-iron-red"><?= $latest ? (bmi($latest['Height'], $latest['Weight']) ?? '—') : '—' ?></dd></div>
        </dl>
    </div>
    <?php if ($measurements): ?>
        <?= weight_chart($measurements) ?>
        <div class="overflow-x-auto rounded-md border border-outline">
            <table class="w-full text-left">
                <thead class="bg-surface-container-high border-b border-outline">
                    <tr><th scope="col" class="<?= TH ?>">Date</th><th scope="col" class="<?= TH ?> text-right">Height (cm)</th><th scope="col" class="<?= TH ?> text-right">Weight (kg)</th><th scope="col" class="<?= TH ?> text-right">BMI</th></tr>
                </thead>
                <tbody class="divide-y divide-outline">
                    <?php foreach ($measurements as $m): ?>
                        <tr><td class="<?= TD ?> tabular-nums"><?= e(date('j M Y', strtotime($m['Date_of_measurement']))) ?></td><td class="<?= TD ?> text-right tabular-nums"><?= e($m['Height']) ?></td><td class="<?= TD ?> text-right tabular-nums"><?= e($m['Weight']) ?></td><td class="<?= TD ?> text-right tabular-nums text-iron-red-text"><?= bmi($m['Height'], $m['Weight']) ?? '—' ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="font-body text-body-sm text-on-surface-muted">Your trainer records these. Ask them if something looks wrong.</p>
    <?php else: ?>
        <p class="font-body text-body-md text-on-surface-muted">No measurements recorded yet.</p>
    <?php endif; ?>
</section>

<section id="profile" class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-5 scroll-mt-8">
    <div class="flex items-center gap-4">
        <?= avatar((int) $user_id, $user['Name'], 'w-14 h-14') ?>
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Information</h2>
    </div>
    <form method="POST" onsubmit="return confirmUpdate('profile')" class="flex flex-col gap-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Email</span>
                <input type="email" name="email" class="field" value="<?= e($user['Email']) ?>" readonly required></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Age</span>
                <input type="number" name="age" min="12" max="120" class="field" value="<?= e($user['Age']) ?>" readonly required></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Gender</span>
                <input type="text" class="field" value="<?= e($user['Gender']) ?>" disabled></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">New password (blank keeps it)</span>
                <input type="password" name="new_password" minlength="6" class="field" autocomplete="new-password" readonly></label>
        </div>
        <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Address</span>
            <textarea name="address" rows="2" class="field" readonly><?= e($user['Address']) ?></textarea></label>
        <div class="flex gap-3">
            <button type="button" data-role="edit" onclick="enableEdit('profile')" class="<?= BTN ?>"><?= icon('edit', 'text-title-lg') ?> Edit</button>
            <button type="submit" name="update" data-role="save" style="display: none;" class="<?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Save</button>
        </div>
    </form>
</section>
<?php app_end();
