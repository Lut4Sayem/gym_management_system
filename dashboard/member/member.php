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

$stmt = $conn->prepare("SELECT tr.Trainer_ID, t.Shift_start, t.Shift_end FROM trains tr JOIN trainer t ON t.Trainer_ID = tr.Trainer_ID WHERE tr.Member_ID = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$myTrainer = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_session'])) {
    $date = $_POST['session_date'] ?? '';
    $time = $_POST['session_time'] ?? '';
    $focus = trim($_POST['focus'] ?? '');
    $shiftStart = substr($myTrainer['Shift_start'] ?? '', 0, 5);
    $shiftEnd = substr($myTrainer['Shift_end'] ?? '', 0, 5);
    if (!$myTrainer) {
        $error = 'You need a trainer before you can book a session.';
    } elseif (DateTime::createFromFormat('Y-m-d', $date) === false || $date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+30 days'))) {
        $error = 'Pick a date within the next 30 days.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $time) || $time < $shiftStart || $time >= $shiftEnd) {
        $error = "Pick a time during your trainer's shift ({$shiftStart}–{$shiftEnd}).";
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM training_session WHERE Trainer_ID = ? AND Session_date = ? AND Session_time = ? AND Status = 'Booked'");
        $stmt->bind_param("iss", $myTrainer['Trainer_ID'], $date, $time);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()[0] > 0) {
            $error = 'Your trainer is already booked at that time. Try another slot.';
        } else {
            $stmt = $conn->prepare("INSERT INTO training_session (Member_ID, Trainer_ID, Session_date, Session_time, Focus) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $user_id, $myTrainer['Trainer_ID'], $date, $time, $focus);
            $stmt->execute();
            $_SESSION['success_message'] = 'Session booked.';
            header('Location: member.php#sessions');
            exit();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_session'])) {
    $sid = (int) $_POST['cancel_session'];
    $stmt = $conn->prepare("UPDATE training_session SET Status = 'Cancelled' WHERE Session_ID = ? AND Member_ID = ? AND Status = 'Booked'");
    $stmt->bind_param("ii", $sid, $user_id);
    $stmt->execute();
    $_SESSION['success_message'] = 'Session cancelled.';
    header('Location: member.php#sessions');
    exit();
}

// Renewal request: lands in the front desk's enquiries list.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['renew_plan'])) {
    $plan_id = (int) $_POST['renew_plan'];
    $stmt = $conn->prepare("SELECT COUNT(*) FROM enquiry WHERE Member_ID = ? AND Status IN ('New', 'Contacted')");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()[0] > 0) {
        $_SESSION['success_message'] = 'You already have a renewal request open. The front desk will be in touch.';
    } else {
        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO enquiry (Name, Phone, Email, Plan_id, Message, Member_ID, Created_at) SELECT Name, '', Email, ?, 'Renewal requested from the member dashboard.', ID, ? FROM user WHERE ID = ?");
        $stmt->bind_param("isi", $plan_id, $now, $user_id);
        $stmt->execute();
        $_SESSION['success_message'] = 'Renewal request sent. Pay at the front desk and your plan is extended right away.';
    }
    header('Location: member.php#plan');
    exit();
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
    SELECT mp.Plan_id, mp.Name, mp.Duration, mp.Amount,
           MAX(r.Date_of_purchase) AS Last_paid,
           DATE_ADD(MAX(r.Date_of_purchase), INTERVAL mp.Duration DAY) AS Valid_until
    FROM uses u
    JOIN membership_plan mp ON mp.Plan_id = u.Plan_ID
    LEFT JOIN receipt r ON r.Member_id = u.Member_ID AND r.Plan_id = u.Plan_ID AND r.Voided_on IS NULL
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

$stmt = $conn->prepare(str_replace('FROM receipt r', ', mp.Plan_id FROM receipt r', RECEIPTS_SQL) . " WHERE r.Member_id = ? ORDER BY r.Date_of_purchase DESC, r.Receipt_no DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT Check_in FROM attendance WHERE Member_ID = ? ORDER BY Check_in DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$visits = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'Check_in');
$visitsThisMonth = count(array_filter($visits, fn($v) => str_starts_with($v, date('Y-m'))));

$stmt = $conn->prepare("SELECT * FROM training_session WHERE Member_ID = ? AND (Session_date >= ? OR Status = 'Done') ORDER BY Status = 'Booked' DESC, Session_date DESC LIMIT 8");
$today = date('Y-m-d');
$stmt->bind_param("is", $user_id, $today);
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT n.*, u.Name AS Author FROM trainer_note n JOIN user u ON u.ID = n.Trainer_ID WHERE n.Member_ID = ? ORDER BY n.Created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$allPlans = $conn->query("SELECT Plan_id, Name, Duration, Amount FROM membership_plan ORDER BY Duration")->fetch_all(MYSQLI_ASSOC);
$equipment = $conn->query("SELECT Name, Type, Quantity FROM gym_equipment ORDER BY Equipment_ID")->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare("SELECT COUNT(*) FROM enquiry WHERE Member_ID = ? AND Status IN ('New', 'Contacted')");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$renewalOpen = $stmt->get_result()->fetch_row()[0] > 0;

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
            <?php if ($renewalOpen): ?>
                <p class="font-body text-body-sm text-on-surface-muted flex items-center gap-2"><?= icon('schedule_send', 'text-iron-red text-body-lg') ?> Renewal requested. Pay at the front desk to extend your plan.</p>
            <?php else: ?>
                <form method="POST" class="flex flex-wrap items-end gap-3 pt-5 border-t border-outline">
                    <label class="flex flex-col gap-1.5 flex-1 min-w-[200px]"><span class="font-label text-label-md text-on-surface-muted">Renew or switch plan</span>
                        <select name="renew_plan" class="field">
                            <?php foreach ($allPlans as $p): ?><option value="<?= e($p['Plan_id']) ?>" <?= (int) $p['Plan_id'] === (int) $plan['Plan_id'] ? 'selected' : '' ?>><?= e($p['Name']) ?> · ৳<?= number_format((float) $p['Amount']) ?></option><?php endforeach; ?>
                        </select></label>
                    <button type="submit" class="<?= BTN ?>"><?= icon('autorenew', 'text-title-lg') ?> Request renewal</button>
                </form>
            <?php endif; ?>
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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <section class="lg:col-span-8 <?= CARD ?> overflow-hidden">
        <div class="px-6 py-4 border-b border-outline"><h2 class="font-headline text-headline-sm uppercase text-on-surface">Payment history</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-high border-b border-outline">
                    <tr><th scope="col" class="<?= TH ?>">Receipt</th><th scope="col" class="<?= TH ?>">Plan</th><th scope="col" class="<?= TH ?>">Paid on</th><th scope="col" class="<?= TH ?> text-right">Amount</th><th scope="col" class="<?= TH ?>"><span class="sr-only">View</span></th></tr>
                </thead>
                <tbody class="divide-y divide-outline">
                    <?php if (!$payments): ?><tr><td colspan="5" class="<?= TD ?> text-on-surface-muted">No payments yet.</td></tr><?php endif; ?>
                    <?php foreach ($payments as $r): ?>
                        <tr class="<?= $r['Voided_on'] ? 'opacity-60' : '' ?>">
                            <td class="<?= TD ?> font-label text-iron-red-text tabular-nums">#<?= e($r['Receipt_no']) ?> <?= $r['Voided_on'] ? chip('Void') : '' ?></td>
                            <td class="<?= TD ?>"><?= e($r['Plan_Name']) ?></td>
                            <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= e(date('j M Y', strtotime($r['Date_of_purchase']))) ?></td>
                            <td class="<?= TD ?> text-right tabular-nums font-label">৳<?= number_format((float) $r['Amount_paid']) ?></td>
                            <td class="<?= TD ?> text-right"><a href="../receptionist/receipt.php?no=<?= e($r['Receipt_no']) ?>" class="<?= BTN_GHOST ?>"><?= icon('visibility', 'text-body-lg') ?> View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="lg:col-span-4 <?= CARD ?> p-6 flex flex-col gap-4">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your visits</h2>
        <dl class="flex flex-wrap gap-x-8 gap-y-3">
            <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">This month</dt><dd class="font-display text-display-lg tabular-nums text-iron-red"><?= $visitsThisMonth ?></dd></div>
            <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">All time</dt><dd class="font-display text-display-lg tabular-nums"><?= count($visits) ?></dd></div>
        </dl>
        <ul class="flex flex-col divide-y divide-outline">
            <?php if (!$visits): ?><li class="py-2 text-on-surface-muted">Check in at the front desk on your next visit.</li><?php endif; ?>
            <?php foreach (array_slice($visits, 0, 5) as $v): ?>
                <li class="py-2 flex justify-between font-body text-body-md tabular-nums"><span><?= e(date('D, j M', strtotime($v))) ?></span><span class="text-on-surface-muted"><?= e(date('H:i', strtotime($v))) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<div id="sessions" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start scroll-mt-8">
    <section class="lg:col-span-7 <?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Training sessions</h2>
        <?php if ($myTrainer): $ss = substr($myTrainer['Shift_start'], 0, 5); $se = substr($myTrainer['Shift_end'], 0, 5); ?>
            <form method="POST" action="member.php#sessions" class="flex flex-wrap gap-4 items-end [&>label]:flex-1 [&>label]:basis-40">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Date</span>
                    <input type="date" name="session_date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="field tabular-nums" required value="<?= e($_POST['session_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>"></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Time (<?= e($ss) ?>–<?= e($se) ?>)</span>
                    <input type="time" name="session_time" min="<?= e($ss) ?>" max="<?= e($se) ?>" step="1800" class="field tabular-nums" required value="<?= e($_POST['session_time'] ?? $ss) ?>"></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface-muted">Focus (optional)</span>
                    <input type="text" name="focus" maxlength="100" class="field" placeholder="e.g. Squat form" value="<?= e($_POST['focus'] ?? '') ?>"></label>
                <button type="submit" name="book_session" value="1" class="<?= BTN ?> basis-full"><?= icon('event_available', 'text-title-lg') ?> Book session with <?= e($trainer['Name']) ?></button>
            </form>
        <?php else: ?>
            <p class="font-body text-body-md text-on-surface-muted">Once the front desk assigns you a trainer, you can book one-to-one sessions here.</p>
        <?php endif; ?>
        <ul class="flex flex-col divide-y divide-outline border-t border-outline">
            <?php if (!$sessions): ?><li class="py-4 text-on-surface-muted">No sessions yet.</li><?php endif; ?>
            <?php foreach ($sessions as $x): ?>
                <li class="py-4 flex flex-wrap items-center justify-between gap-3">
                    <span><span class="block font-title text-title-md tabular-nums"><?= e(date('D, j M', strtotime($x['Session_date']))) ?> · <?= e(substr($x['Session_time'], 0, 5)) ?></span>
                        <span class="block font-body text-body-sm text-on-surface-muted"><?= e($x['Focus'] ?: 'General session') ?></span></span>
                    <span class="flex items-center gap-2"><?= chip($x['Status']) ?>
                        <?php if ($x['Status'] === 'Booked'): ?>
                            <form method="POST" action="member.php#sessions" onsubmit="return confirm('Cancel this session?')"><button type="submit" name="cancel_session" value="<?= e($x['Session_ID']) ?>" class="<?= BTN_GHOST ?>">Cancel</button></form>
                        <?php endif; ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="lg:col-span-5 <?= CARD ?> p-6 sm:p-8 flex flex-col gap-4">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">From your trainer</h2>
        <?php if (!$notes): ?><p class="font-body text-body-md text-on-surface-muted">Workout plans and notes from your trainer will show up here.</p><?php endif; ?>
        <?php foreach ($notes as $n): ?>
            <article class="rounded-md bg-surface-container-high border border-outline p-4 flex flex-col gap-2">
                <div class="flex items-baseline justify-between gap-3"><h3 class="font-title text-title-md"><?= e($n['Title']) ?></h3><span class="font-body text-body-sm text-on-surface-muted tabular-nums shrink-0"><?= e(date('j M', strtotime($n['Created_at']))) ?></span></div>
                <p class="font-body text-body-md text-on-surface whitespace-pre-line"><?= e($n['Body']) ?></p>
            </article>
        <?php endforeach; ?>
    </section>
</div>

<section id="progress" class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-6 scroll-mt-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Progress</h2>
        <dl class="flex flex-wrap gap-x-8 gap-y-3">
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

<section id="gym" class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-6 scroll-mt-8">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Gym info</h2>
        <p class="font-body text-body-md text-on-surface-muted flex items-center gap-2"><?= icon('location_on', 'text-iron-red text-body-lg') ?> Banani, Dhaka · Open daily 08:00–20:00</p>
    </div>
    <div>
        <h3 class="font-label text-label-md uppercase tracking-widest text-iron-red-text mb-3">Membership plans</h3>
        <div <?= fill_row(count($allPlans), [2, 3, 5, 5], '0.75rem') ?>>
            <?php foreach ($allPlans as $p): $mine = $plan && (int) $p['Plan_id'] === (int) $plan['Plan_id']; ?>
                <div class="rounded-md border <?= $mine ? 'border-iron-red bg-iron-red-tint' : 'border-outline bg-surface-container-high' ?> p-4">
                    <p class="font-title text-title-md"><?= e($p['Name']) ?></p>
                    <?= fit_num('৳' . number_format((float) $p['Amount']), 'text-on-surface', '32px') ?>
                    <p class="font-body text-body-sm text-on-surface-muted"><?= e($p['Duration']) ?> days<?= $mine ? ' · your plan' : '' ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="font-body text-body-sm text-on-surface-muted mt-3">To renew or switch, use "Request renewal" above or visit the front desk. Payment is taken at the desk.</p>
    </div>
    <div>
        <h3 class="font-label text-label-md uppercase tracking-widest text-iron-red-text mb-3">Equipment</h3>
        <div <?= fill_row(count($equipment), [2, 3, 5, 5], '0.75rem') ?>>
            <?php foreach ($equipment as $eq): $src = img(equipment_img_key($eq['Name']), '../../'); ?>
                <div class="relative rounded-md overflow-hidden border border-outline bg-surface-container-high aspect-[4/3] flex items-end p-3">
                    <?php if ($src): ?><img src="<?= e($src) ?>" alt="" class="absolute inset-0 w-full h-full object-cover"><div class="absolute inset-0 bg-gradient-to-t from-surface to-transparent"></div><?php endif; ?>
                    <p class="relative font-label text-label-lg uppercase text-on-surface"><?= e($eq['Name']) ?> <span class="text-on-surface-muted tabular-nums">×<?= e($eq['Quantity']) ?></span></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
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
