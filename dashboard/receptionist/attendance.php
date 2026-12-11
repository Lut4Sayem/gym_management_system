<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

$today = date('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = (int) ($_POST['member_id'] ?? 0);
    if (isset($_POST['undo_id'])) {
        $id = (int) $_POST['undo_id'];
        $stmt = $conn->prepare("DELETE FROM attendance WHERE Attendance_ID = ? AND DATE(Check_in) = ?");
        $stmt->bind_param("is", $id, $today);
        $stmt->execute();
        $_SESSION['success_message'] = 'Check-in removed.';
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE Member_ID = ? AND DATE(Check_in) = ?");
        $stmt->bind_param("is", $member_id, $today);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()[0] > 0) {
            $_SESSION['error_message'] = 'That member is already checked in today.';
        } else {
            try {
                $now = date('Y-m-d H:i:s');
                $stmt = $conn->prepare("INSERT INTO attendance (Member_ID, Check_in, Recorded_by) VALUES (?, ?, ?)");
                $stmt->bind_param("isi", $member_id, $now, $_SESSION['user_id']);
                $stmt->execute();
                $_SESSION['success_message'] = 'Checked in.';
            } catch (mysqli_sql_exception $ex) {
                $_SESSION['error_message'] = 'Please pick a member from the list.';
            }
        }
    }
    header('Location: attendance.php');
    exit();
}

$members = membership_rows($conn);
$stmt = $conn->prepare("
    SELECT a.Attendance_ID, a.Member_ID, a.Check_in, u.Name
    FROM attendance a JOIN user u ON u.ID = a.Member_ID
    WHERE DATE(a.Check_in) = ? ORDER BY a.Check_in DESC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$visits = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$status = array_column(array_map(fn($m) => ['ID' => $m['ID'], 's' => membership_status($m['Valid_until'])], $members), 's', 'ID');

$success = $_SESSION['success_message'] ?? '';
$error = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
app_start('Check-in', 'Check-in', current_user_name($conn));
page_title('Front desk', 'Member', 'Check-in', pill(count($visits) . ' visits today'));
alerts($success, $error);
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <section class="lg:col-span-5 <?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex items-center gap-2 pb-3 border-b border-outline">
            <?= icon('how_to_reg', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Check a member in</h2>
        </div>
        <label class="relative flex items-center">
            <?= icon('search', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') ?>
            <span class="sr-only">Find member</span>
            <input type="search" data-search-target="#checkinList" placeholder="Type a name or email" class="field pl-11" autofocus>
        </label>
        <ul id="checkinList" class="flex flex-col divide-y divide-outline max-h-[480px] overflow-y-auto -mx-2">
            <?php foreach ($members as $m): $s = $status[$m['ID']]; ?>
                <li class="search-row px-2 py-3 flex items-center justify-between gap-3" data-search="<?= e(strtolower($m['Name'] . ' ' . $m['Email'])) ?>">
                    <span class="flex items-center gap-3 min-w-0">
                        <?= avatar((int) $m['ID'], $m['Name'], 'w-10 h-10') ?>
                        <span class="min-w-0">
                            <span class="block font-title text-title-md break-words"><?= e($m['Name']) ?></span>
                            <span class="flex items-center gap-2 text-body-sm text-on-surface-muted"><?= chip($s) ?></span>
                        </span>
                    </span>
                    <form method="POST" <?= in_array($s, ['Expired', 'No payment'], true) ? 'onsubmit="return confirm(\'This membership is not active. Check in anyway?\')"' : '' ?>>
                        <input type="hidden" name="member_id" value="<?= e($m['ID']) ?>">
                        <button type="submit" class="<?= BTN ?> px-4 py-2"><?= icon('login', 'text-body-lg') ?> Check in</button>
                    </form>
                </li>
            <?php endforeach; ?>
            <li data-no-match hidden class="px-2 py-3 text-on-surface-muted">No member matches that search.</li>
        </ul>
    </section>

    <section class="lg:col-span-7 <?= CARD ?> overflow-hidden">
        <div class="px-6 py-4 border-b border-outline"><h2 class="font-headline text-headline-sm uppercase text-on-surface">Today's visits</h2></div>
        <ul class="divide-y divide-outline">
            <?php if (!$visits): ?><li class="px-6 py-5 text-on-surface-muted">Nobody has checked in yet today.</li><?php endif; ?>
            <?php foreach ($visits as $v): ?>
                <li class="px-6 py-4 flex items-center justify-between gap-3">
                    <span class="flex items-center gap-3"><?= avatar((int) $v['Member_ID'], $v['Name'], 'w-10 h-10') ?><span class="font-title text-title-md"><?= e($v['Name']) ?></span></span>
                    <span class="flex items-center gap-3">
                        <span class="font-label text-label-lg tabular-nums text-on-surface-muted"><?= e(date('H:i', strtotime($v['Check_in']))) ?></span>
                        <form method="POST" onsubmit="return confirm('Remove this check-in?')">
                            <input type="hidden" name="undo_id" value="<?= e($v['Attendance_ID']) ?>">
                            <button type="submit" class="<?= BTN_GHOST ?> px-3" aria-label="Undo check-in for <?= e($v['Name']) ?>"><?= icon('undo', 'text-iron-red text-body-lg') ?></button>
                        </form>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php app_end();
