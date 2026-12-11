<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_once('../../includes/profile.php');
require_role('Admin');

$error = profile_handle($conn, 'admin.php');
$admin = profile_user($conn);

// Forgot-password requests: the admin sets a temporary password and tells the person.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_request_id'])) {
    $rid = (int) $_POST['reset_request_id'];
    $temp = $_POST['temp_password'] ?? '';
    if (isset($_POST['dismiss'])) {
        $stmt = $conn->prepare("UPDATE password_reset_request SET Resolved_at = ? WHERE Request_ID = ?");
        $now = date('Y-m-d H:i:s');
        $stmt->bind_param("si", $now, $rid);
        $stmt->execute();
        $_SESSION['success_message'] = 'Request dismissed.';
        header('Location: admin.php');
        exit();
    } elseif (strlen($temp) < 6) {
        $error = 'The temporary password must be at least 6 characters.';
    } else {
        $hash = password_hash($temp, PASSWORD_DEFAULT);
        $now = date('Y-m-d H:i:s');
        $conn->begin_transaction();
        $stmt = $conn->prepare("UPDATE user u JOIN password_reset_request p ON p.User_ID = u.ID SET u.Password = ?, p.Resolved_at = ? WHERE p.Request_ID = ? AND p.Resolved_at IS NULL");
        $stmt->bind_param("ssi", $hash, $now, $rid);
        $stmt->execute();
        $conn->commit();
        $_SESSION['success_message'] = 'Temporary password set. Give it to the person and ask them to change it from their profile.';
        header('Location: admin.php');
        exit();
    }
}
$resets = $conn->query("
    SELECT p.Request_ID, p.Requested_at, u.Name, u.Email, u.User_type
    FROM password_reset_request p JOIN user u ON u.ID = p.User_ID
    WHERE p.Resolved_at IS NULL ORDER BY p.Requested_at
")->fetch_all(MYSQLI_ASSOC);

// Quick numbers for the dashboard.
$counts = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM member) AS members,
        (SELECT COUNT(*) FROM trainer) AS trainers,
        (SELECT COUNT(*) FROM gym_equipment) AS machines,
        (SELECT COALESCE(SUM(Quantity), 0) FROM gym_equipment) AS equipment,
        (SELECT COUNT(*) FROM receipt WHERE Voided_on IS NULL) AS receipts,
        (SELECT COALESCE(SUM(Amount_paid), 0) FROM receipt WHERE Voided_on IS NULL) AS revenue
")->fetch_assoc();

// Active = the member's latest payment for their current plan has not run out yet.
$active = (int) $conn->query("
    SELECT COUNT(*) FROM (
        SELECT u.Member_ID
        FROM uses u
        JOIN membership_plan mp ON mp.Plan_id = u.Plan_ID
        JOIN receipt r ON r.Member_id = u.Member_ID AND r.Plan_id = u.Plan_ID AND r.Voided_on IS NULL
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
<?php if ($resets): ?>
<section class="<?= CARD ?> border-iron-red/50 p-6 sm:p-8 flex flex-col gap-4">
    <div class="flex items-center gap-2"><?= icon('lock_reset', 'text-iron-red text-headline-sm') ?>
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Password Reset Requests</h2></div>
    <ul class="divide-y divide-outline">
        <?php foreach ($resets as $r): ?>
            <li class="py-4 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-title text-title-md"><?= e($r['Name']) ?> <span class="text-on-surface-muted font-body text-body-sm">· <?= e($r['User_type'] === 'Receptionist' ? 'Front Desk' : $r['User_type']) ?></span></p>
                    <p class="font-body text-body-sm text-on-surface-muted"><?= e($r['Email']) ?> · asked <?= e(date('j M, H:i', strtotime($r['Requested_at']))) ?></p>
                </div>
                <form method="POST" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="reset_request_id" value="<?= e($r['Request_ID']) ?>">
                    <input type="text" name="temp_password" minlength="6" placeholder="Temporary password" class="field !w-56" aria-label="Temporary password for <?= e($r['Name']) ?>">
                    <button type="submit" class="<?= BTN ?> py-2.5">Set password</button>
                    <button type="submit" name="dismiss" value="1" formnovalidate class="<?= BTN_GHOST ?>">Dismiss</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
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

<?php profile_section($admin, $error !== '' && isset($_POST['save_profile'])); ?>
<?php app_end();
