<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Trainer');

$trainer_id = $_SESSION['user_id'];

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
app_start('Trainer Dashboard', 'Dashboard', $trainer['Name']);
banner('banner-trainer', 'Coaching floor · ' . date('l, j F Y'), 'Welcome back,', explode(' ', trim($trainer['Name']))[0]);
?>
<section class="grid grid-cols-1 sm:grid-cols-3 gap-6">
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
                <a href="manage_measurements.php?member_id=<?= e($m['ID']) ?>" class="<?= BTN ?> w-full py-2.5"><?= icon('monitoring', 'text-title-lg') ?> Measurements</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php app_end();
