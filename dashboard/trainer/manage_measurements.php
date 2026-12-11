<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Trainer');

$trainer_id = $_SESSION['user_id'];
$member_id = (int) ($_GET['member_id'] ?? 0);

// Trainers may only see members assigned to them.
$stmt = $conn->prepare("
    SELECT u.ID, u.Name, u.Age, u.Gender
    FROM trains tr JOIN user u ON u.ID = tr.Member_ID
    WHERE tr.Trainer_ID = ? AND tr.Member_ID = ?
");
$stmt->bind_param("ii", $trainer_id, $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
if (!$member) {
    header('Location: trainer.php');
    exit();
}

$error = '';
$self = 'manage_measurements.php?member_id=' . $member_id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        $stmt = $conn->prepare("DELETE FROM body_measurement WHERE Measurement_ID = ? AND Member_ID = ?");
        $stmt->bind_param("ii", $id, $member_id);
        $stmt->execute();
        $_SESSION['success_message'] = 'Measurement deleted.';
        header('Location: ' . $self);
        exit();
    }

    if (isset($_POST['note_delete_id'])) {
        $id = (int) $_POST['note_delete_id'];
        $stmt = $conn->prepare("DELETE FROM trainer_note WHERE Note_ID = ? AND Member_ID = ?");
        $stmt->bind_param("ii", $id, $member_id);
        $stmt->execute();
        $_SESSION['success_message'] = 'Note deleted.';
        header('Location: ' . $self . '#notes');
        exit();
    }
    if (isset($_POST['note_title'])) {
        $title = trim($_POST['note_title']);
        $body = trim($_POST['note_body'] ?? '');
        if ($title === '' || $body === '') {
            $error = 'A note needs a title and some text.';
        } else {
            $now = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO trainer_note (Member_ID, Trainer_ID, Title, Body, Created_at) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $member_id, $trainer_id, $title, $body, $now);
            $stmt->execute();
            $_SESSION['success_message'] = 'Note saved. ' . explode(' ', $member['Name'])[0] . ' can see it on their dashboard.';
            header('Location: ' . $self . '#notes');
            exit();
        }
    }

    $height = (float) ($_POST['height'] ?? 0);
    $weight = (float) ($_POST['weight'] ?? 0);
    $date = $_POST['date'] ?? '';

    if (isset($_POST['note_title'])) {
        // the note's own error is already set above
    } elseif ($height < 50 || $height > 272) {
        $error = 'Height should be between 50 and 272 cm.';
    } elseif ($weight < 20 || $weight > 400) {
        $error = 'Weight should be between 20 and 400 kg.';
    } elseif (DateTime::createFromFormat('Y-m-d', $date) === false || $date > date('Y-m-d')) {
        $error = 'Pick a real date that isn\'t in the future.';
    } elseif (isset($_POST['measurement_id'])) {
        $id = (int) $_POST['measurement_id'];
        $stmt = $conn->prepare("UPDATE body_measurement SET Height = ?, Weight = ?, Date_of_measurement = ? WHERE Measurement_ID = ? AND Member_ID = ?");
        $stmt->bind_param("ddsii", $height, $weight, $date, $id, $member_id);
        $stmt->execute();
        $_SESSION['success_message'] = 'Measurement updated.';
        header('Location: ' . $self);
        exit();
    } else {
        $stmt = $conn->prepare("INSERT INTO body_measurement (Member_ID, Trainer_ID, Height, Weight, Date_of_measurement) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iidds", $member_id, $trainer_id, $height, $weight, $date);
        $stmt->execute();
        $_SESSION['success_message'] = 'Measurement added.';
        header('Location: ' . $self);
        exit();
    }
}

$stmt = $conn->prepare("
    SELECT bm.Measurement_ID, bm.Height, bm.Weight, bm.Date_of_measurement, u.Name AS Recorded_by
    FROM body_measurement bm LEFT JOIN user u ON u.ID = bm.Trainer_ID
    WHERE bm.Member_ID = ?
    ORDER BY bm.Date_of_measurement DESC, bm.Measurement_ID DESC
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT n.*, u.Name AS Author FROM trainer_note n JOIN user u ON u.ID = n.Trainer_ID WHERE n.Member_ID = ? ORDER BY n.Created_at DESC");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$latest = $rows[0] ?? null;
$first = $rows ? $rows[count($rows) - 1] : null;
$change = ($latest && $first && $latest !== $first) ? $latest['Weight'] - $first['Weight'] : null;

app_start('Member Progress', 'My Members', current_user_name($conn));
?>
<header class="<?= CARD ?> p-6 flex flex-wrap items-center justify-between gap-6">
    <div class="flex items-center gap-5">
        <?= avatar((int) $member['ID'], $member['Name'], 'w-20 h-20') ?>
        <div>
            <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text">Member progress</p>
            <h1 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface"><?= e($member['Name']) ?></h1>
            <p class="font-body text-body-md text-on-surface-muted"><?= e($member['Age']) ?> · <?= e($member['Gender']) ?></p>
        </div>
    </div>
    <dl class="flex flex-wrap gap-x-8 gap-y-3">
        <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Weight</dt><dd class="font-display text-headline-lg tabular-nums"><?= $latest ? e((float) $latest['Weight']) . ' kg' : '—' ?></dd></div>
        <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">BMI</dt><dd class="font-display text-headline-lg tabular-nums text-iron-red"><?= $latest ? (bmi($latest['Height'], $latest['Weight']) ?? '—') : '—' ?></dd></div>
        <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Change</dt><dd class="font-display text-headline-lg tabular-nums"><?= $change === null ? '—' : sprintf('%+.1f kg', $change) ?></dd></div>
    </dl>
</header>
<?php alerts($success, $error); ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <section class="lg:col-span-8 <?= CARD ?> p-6 flex flex-col gap-4">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Weight trend</h2>
        <?= weight_chart($rows) ?>
    </section>
    <aside class="lg:col-span-4 <?= CARD ?> p-6 flex flex-col gap-5">
        <div class="flex items-center gap-2 pb-3 border-b border-outline">
            <?= icon('add_circle', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Add Measurement</h2>
        </div>
        <form method="POST" action="<?= e($self) ?>" class="flex flex-col gap-4">
            <div class="grid grid-cols-2 gap-4">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Height (cm)</span>
                    <input type="number" step="0.01" min="50" max="272" name="height" class="field tabular-nums" required value="<?= e($_POST['height'] ?? ($rows[0]['Height'] ?? '')) ?>"></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Weight (kg)</span>
                    <input type="number" step="0.01" min="20" max="400" name="weight" class="field tabular-nums" required value="<?= e($_POST['weight'] ?? '') ?>"></label>
            </div>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Date</span>
                <input type="date" name="date" max="<?= date('Y-m-d') ?>" class="field tabular-nums" required value="<?= e($_POST['date'] ?? date('Y-m-d')) ?>"></label>
            <button type="submit" class="mt-2 w-full <?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Save Measurement</button>
        </form>
    </aside>
</div>

<section class="<?= CARD ?> overflow-hidden">
    <div class="px-6 py-4 border-b border-outline flex items-center justify-between">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">History</h2>
        <a href="trainer.php#members" class="font-label text-label-md text-iron-red-text hover:underline">Back to my members</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-high border-b border-outline">
                <tr><th scope="col" class="<?= TH ?>">Date</th><th scope="col" class="<?= TH ?> text-right">Height (cm)</th><th scope="col" class="<?= TH ?> text-right">Weight (kg)</th><th scope="col" class="<?= TH ?> text-right">Change</th><th scope="col" class="<?= TH ?> text-right">BMI</th><th scope="col" class="<?= TH ?>">Recorded by</th><th scope="col" class="<?= TH ?>"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody class="divide-y divide-outline">
                <?php if (!$rows): ?><tr><td colspan="7" class="<?= TD ?> text-on-surface-muted">No measurements yet.</td></tr><?php endif; ?>
                <?php foreach ($rows as $i => $r):
                    $prev = $rows[$i + 1] ?? null; // newest first
                    $diff = $prev ? $r['Weight'] - $prev['Weight'] : null; ?>
                    <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                        <td class="<?= TD ?> tabular-nums"><?= e(date('j M Y', strtotime($r['Date_of_measurement']))) ?></td>
                        <td class="<?= TD ?> text-right tabular-nums"><?= e($r['Height']) ?></td>
                        <td class="<?= TD ?> text-right tabular-nums font-label"><?= e($r['Weight']) ?></td>
                        <td class="<?= TD ?> text-right tabular-nums <?= $diff > 0 ? 'text-warning' : ($diff < 0 ? 'text-success' : 'text-on-surface-muted') ?>"><?= $diff === null ? '—' : sprintf('%+.1f kg', $diff) ?></td>
                        <td class="<?= TD ?> text-right tabular-nums text-iron-red-text"><?= bmi($r['Height'], $r['Weight']) ?? '—' ?></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($r['Recorded_by'] ?? '—') ?></td>
                        <td class="<?= TD ?>"><span class="flex justify-end gap-2">
                            <button type="button" data-toggle="m<?= e($r['Measurement_ID']) ?>" aria-expanded="false" aria-label="Edit measurement" class="<?= BTN_GHOST ?> px-3"><?= icon('edit', 'text-iron-red text-body-lg') ?></button>
                            <form method="POST" action="<?= e($self) ?>" onsubmit="return confirmDelete('measurement')">
                                <input type="hidden" name="delete_id" value="<?= e($r['Measurement_ID']) ?>">
                                <button type="submit" aria-label="Delete measurement" class="<?= BTN_GHOST ?> px-3"><?= icon('delete', 'text-iron-red text-body-lg') ?></button>
                            </form>
                        </span></td>
                    </tr>
                    <tr id="m<?= e($r['Measurement_ID']) ?>" hidden class="bg-surface-container-high">
                        <td colspan="7" class="px-6 py-4">
                            <form method="POST" action="<?= e($self) ?>" class="flex flex-wrap items-end gap-4">
                                <input type="hidden" name="measurement_id" value="<?= e($r['Measurement_ID']) ?>">
                                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Date</span><input type="date" name="date" max="<?= date('Y-m-d') ?>" class="field tabular-nums" required value="<?= e($r['Date_of_measurement']) ?>"></label>
                                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Height (cm)</span><input type="number" step="0.01" min="50" max="272" name="height" class="field tabular-nums !w-32" required value="<?= e($r['Height']) ?>"></label>
                                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Weight (kg)</span><input type="number" step="0.01" min="20" max="400" name="weight" class="field tabular-nums !w-32" required value="<?= e($r['Weight']) ?>"></label>
                                <button type="submit" class="<?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="notes" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start scroll-mt-8">
    <div class="lg:col-span-8 flex flex-col gap-4">
        <h2 class="font-headline text-headline-md uppercase text-on-surface">Notes &amp; <span class="text-iron-red">Workout Plans</span></h2>
        <?php if (!$notes): ?><p class="<?= CARD ?> p-6 text-on-surface-muted">No notes yet. Write a plan or feedback and the member sees it on their dashboard.</p><?php endif; ?>
        <?php foreach ($notes as $n): ?>
            <article class="<?= CARD ?> p-6 flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-title text-title-lg"><?= e($n['Title']) ?></h3>
                        <p class="font-body text-body-sm text-on-surface-muted"><?= e($n['Author']) ?> · <?= e(date('j M Y', strtotime($n['Created_at']))) ?></p>
                    </div>
                    <form method="POST" action="<?= e($self) ?>" onsubmit="return confirmDelete('note')">
                        <input type="hidden" name="note_delete_id" value="<?= e($n['Note_ID']) ?>">
                        <button type="submit" aria-label="Delete note" class="<?= BTN_GHOST ?> px-3"><?= icon('delete', 'text-iron-red text-body-lg') ?></button>
                    </form>
                </div>
                <p class="font-body text-body-md text-on-surface whitespace-pre-line"><?= e($n['Body']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
    <aside class="lg:col-span-4 <?= CARD ?> p-6 flex flex-col gap-4">
        <div class="flex items-center gap-2 pb-3 border-b border-outline"><?= icon('edit_note', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">New Note</h2></div>
        <form method="POST" action="<?= e($self) ?>#notes" class="flex flex-col gap-4">
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Title</span><input type="text" name="note_title" maxlength="100" class="field" placeholder="e.g. Week 3 plan" required value="<?= e($_POST['note_title'] ?? '') ?>"></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Note</span><textarea name="note_body" rows="6" class="field" placeholder="Exercises, sets, diet tips…" required><?= e($_POST['note_body'] ?? '') ?></textarea></label>
            <button type="submit" class="<?= BTN ?>"><?= icon('send', 'text-title-lg') ?> Save Note</button>
        </form>
    </aside>
</section>
<?php app_end();
