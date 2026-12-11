<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_once('../../includes/profile.php');
require_role('Trainer');

$trainer_id = $_SESSION['user_id'];
$error = profile_handle($conn, 'trainer.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['session_id'])) {
    $status = ($_POST['status'] ?? '') === 'Done' ? 'Done' : 'Cancelled';
    $sid = (int) $_POST['session_id'];
    $stmt = $conn->prepare("UPDATE training_session SET Status = ? WHERE Session_ID = ? AND Trainer_ID = ? AND Status = 'Booked'");
    $stmt->bind_param("sii", $status, $sid, $trainer_id);
    $stmt->execute();
    $_SESSION['success_message'] = $status === 'Done' ? 'Session marked as done.' : 'Session cancelled.';
    header('Location: trainer.php#sessions');
    exit();
}

$stmt = $conn->prepare("
    SELECT u.Name, u.Email, t.Hourly_wage, t.Shift_start, t.Shift_end
    FROM user u JOIN trainer t ON t.Trainer_ID = u.ID
    WHERE u.ID = ?
");
$stmt->bind_param("i", $trainer_id);
$stmt->execute();
$trainer = $stmt->get_result()->fetch_assoc();
if (!$trainer) {
    exit('Trainer record not found. Ask an admin to check the trainer table.');
}

// Assigned members with their latest measurement (if any).
$stmt = $conn->prepare("
    SELECT u.ID, u.Name, u.Age, u.Gender,
           bm.Height, bm.Weight, bm.Date_of_measurement
    FROM trains tr
    JOIN user u ON u.ID = tr.Member_ID
    LEFT JOIN body_measurement bm ON bm.Measurement_ID = (
        SELECT b.Measurement_ID FROM body_measurement b
        WHERE b.Member_ID = tr.Member_ID
        ORDER BY b.Date_of_measurement DESC, b.Measurement_ID DESC
        LIMIT 1
    )
    WHERE tr.Trainer_ID = ?
    ORDER BY u.Name
");
$stmt->bind_param("i", $trainer_id);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Booked sessions from today on, plus the last week's history.
$stmt = $conn->prepare("
    SELECT s.*, u.Name FROM training_session s JOIN user u ON u.ID = s.Member_ID
    WHERE s.Trainer_ID = ? AND s.Session_date >= ?
    ORDER BY s.Status = 'Booked' DESC, s.Session_date, s.Session_time
");
$weekAgo = date('Y-m-d', strtotime('-7 days'));
$stmt->bind_param("is", $trainer_id, $weekAgo);
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$upcoming = count(array_filter($sessions, fn($x) => $x['Status'] === 'Booked'));

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
app_start('Trainer Dashboard', 'Dashboard', $trainer['Name']);
banner('banner-trainer', 'Coaching floor · ' . date('l, j F Y'), 'Welcome back,', explode(' ', trim($trainer['Name']))[0]);
alerts($success, $error);
?>
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <article class="rounded-card bg-iron-red text-on-primary p-6 flex flex-col gap-2">
        <span class="font-label text-label-md uppercase flex items-center justify-between">Your shift <?= icon('schedule', 'text-headline-sm') ?></span>
        <p class="font-display text-display-lg tabular-nums"><?= e(substr($trainer['Shift_start'], 0, 5)) ?>–<?= e(substr($trainer['Shift_end'], 0, 5)) ?></p>
    </article>
    <article class="<?= CARD ?> p-6 flex flex-col gap-2">
        <span class="font-label text-label-md uppercase text-on-surface-muted flex items-center justify-between">Hourly rate <?= icon('payments', 'text-iron-red text-headline-sm') ?></span>
        <p class="font-display text-display-lg tabular-nums">৳<?= number_format((float) $trainer['Hourly_wage']) ?></p>
    </article>
    <article class="<?= CARD ?> p-6 flex flex-col gap-2">
        <span class="font-label text-label-md uppercase text-on-surface-muted flex items-center justify-between">Assigned members <?= icon('groups', 'text-iron-red text-headline-sm') ?></span>
        <p class="font-display text-display-lg tabular-nums"><?= count($members) ?></p>
    </article>
    <article class="<?= CARD ?> p-6 flex flex-col gap-2">
        <span class="font-label text-label-md uppercase text-on-surface-muted flex items-center justify-between">Upcoming sessions <?= icon('event', 'text-iron-red text-headline-sm') ?></span>
        <p class="font-display text-display-lg tabular-nums"><?= $upcoming ?></p>
    </article>
</section>

<section id="sessions" class="<?= CARD ?> overflow-hidden scroll-mt-8">
    <div class="px-6 py-4 border-b border-outline flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Sessions</h2>
        <p class="font-body text-body-sm text-on-surface-muted">Members book these from their dashboard.</p>
    </div>
    <ul class="divide-y divide-outline">
        <?php if (!$sessions): ?><li class="px-6 py-5 text-on-surface-muted">No sessions booked.</li><?php endif; ?>
        <?php foreach ($sessions as $x): ?>
            <li class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 <?= $x['Status'] === 'Booked' ? '' : 'opacity-70' ?>">
                <span class="flex items-center gap-4">
                    <span class="w-16 text-center rounded-md bg-surface-container-high border border-outline py-1.5">
                        <span class="block font-label text-label-sm uppercase text-iron-red-text"><?= e(date('D', strtotime($x['Session_date']))) ?></span>
                        <span class="block font-display text-headline-sm tabular-nums"><?= e(date('j M', strtotime($x['Session_date']))) ?></span>
                    </span>
                    <?= avatar((int) $x['Member_ID'], $x['Name'], 'w-10 h-10') ?>
                    <span><span class="block font-title text-title-md"><?= e($x['Name']) ?> <span class="font-label text-label-md text-on-surface-muted tabular-nums">· <?= e(substr($x['Session_time'], 0, 5)) ?></span></span>
                        <span class="block font-body text-body-sm text-on-surface-muted"><?= e($x['Focus'] ?: 'General session') ?></span></span>
                </span>
                <?php if ($x['Status'] === 'Booked'): ?>
                    <form method="POST" class="flex gap-2">
                        <input type="hidden" name="session_id" value="<?= e($x['Session_ID']) ?>">
                        <button type="submit" name="status" value="Done" class="<?= BTN ?> px-4 py-2"><?= icon('check', 'text-body-lg') ?> Done</button>
                        <button type="submit" name="status" value="Cancelled" class="<?= BTN_GHOST ?>" onclick="return confirm('Cancel this session?')">Cancel</button>
                    </form>
                <?php else: ?><?= chip($x['Status']) ?><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section id="members" class="flex flex-col gap-5 scroll-mt-8">
    <h2 class="font-headline text-headline-md uppercase text-on-surface">My <span class="text-iron-red">Members</span></h2>
    <?php if (!$members): ?>
        <p class="<?= CARD ?> p-6 text-on-surface-muted">No members are assigned to you yet. The front desk assigns members to trainers.</p>
    <?php endif; ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <?php foreach ($members as $m): $b = bmi($m['Height'], $m['Weight']); ?>
            <article class="<?= CARD ?> p-6 flex flex-col gap-5">
                <div class="flex items-center gap-4">
                    <?= avatar((int) $m['ID'], $m['Name'], 'w-14 h-14') ?>
                    <div class="min-w-0">
                        <h3 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($m['Name']) ?></h3>
                        <p class="font-body text-body-sm text-on-surface-muted"><?= e($m['Age']) ?> · <?= e($m['Gender']) ?></p>
                    </div>
                </div>
                <dl class="grid grid-cols-3 gap-3 py-4 border-y border-outline">
                    <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Height</dt><dd class="font-title text-title-lg tabular-nums"><?= $m['Height'] ? e((float) $m['Height']) : '—' ?></dd></div>
                    <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Weight</dt><dd class="font-title text-title-lg tabular-nums"><?= $m['Weight'] ? e((float) $m['Weight']) : '—' ?></dd></div>
                    <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">BMI</dt><dd class="font-title text-title-lg tabular-nums text-iron-red-text"><?= $b ?? '—' ?></dd></div>
                </dl>
                <p class="font-body text-body-sm text-on-surface-muted -mt-2">Last measured: <?= $m['Date_of_measurement'] ? e(date('j M Y', strtotime($m['Date_of_measurement']))) : 'never' ?></p>
                <a href="manage_measurements.php?member_id=<?= e($m['ID']) ?>" class="<?= BTN ?> w-full py-2.5"><?= icon('monitoring', 'text-title-lg') ?> Progress &amp; Notes</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php profile_section(profile_user($conn), $error !== '', ['Shift' => substr($trainer['Shift_start'], 0, 5) . '–' . substr($trainer['Shift_end'], 0, 5), 'Hourly rate' => '৳' . number_format((float) $trainer['Hourly_wage'])]); ?>
<?php app_end();
