<?php
// One receipt, printable. Front desk and admin can open any receipt; a member only their own.
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');

$stmt = $conn->prepare(str_replace("FROM receipt r", ", mp.Duration, u.Email AS Member_Email FROM receipt r", RECEIPTS_SQL) . " WHERE r.Receipt_no = ?");
$no = (int) ($_GET['no'] ?? 0);
$stmt->bind_param("i", $no);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();

$role = $_SESSION['User_type'];
$allowed = $r && ($role === 'Admin' || $role === 'Receptionist' || ($role === 'Member' && (int) $r['Member_ID'] === (int) $_SESSION['user_id']));
if (!$allowed) {
    http_response_code(404);
    exit('Receipt not found.');
}
$back = ['Admin' => '../admin/reports.php', 'Receptionist' => 'receipts.php', 'Member' => '../member/member.php#plan'][$role];
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$validUntil = date('j M Y', strtotime($r['Date_of_purchase'] . ' +' . (int) $r['Duration'] . ' days'));

page_head('Receipt #' . $r['Receipt_no'], '../../', 'min-h-screen print:bg-white');
?>
<main class="max-w-3xl mx-auto p-5 sm:p-10 flex flex-col gap-6 print:p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="<?= $back ?>" class="<?= BTN_GHOST ?>"><?= icon('arrow_back', 'text-body-lg') ?> Back</a>
        <button type="button" onclick="window.print()" class="<?= BTN ?>"><?= icon('print', 'text-title-lg') ?> Print</button>
    </div>
    <div class="print:hidden"><?php alerts($success); ?></div>
    <article class="relative rounded-card bg-surface-white text-on-surface-white p-8 lg:p-12 flex flex-col gap-8 print:rounded-none">
        <?php if ($r['Voided_on']): ?>
            <p class="absolute top-8 right-8 rotate-6 border-4 border-iron-red text-iron-red font-display text-headline-lg uppercase px-4 py-1 rounded-md">Void</p>
        <?php endif; ?>
        <header class="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-black/10">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-md bg-iron-red flex items-center justify-center"><?= icon('fitness_center', 'text-on-primary text-headline-sm') ?></span>
                <div>
                    <p class="font-display text-headline-md uppercase tracking-wider">IRONHOUSE <span class="text-iron-red">GYM</span></p>
                    <p class="font-body text-body-sm text-[#52525B]">Banani, Dhaka</p>
                </div>
            </div>
            <div class="text-right">
                <p class="font-label text-label-md uppercase text-[#52525B]">Official receipt</p>
                <p class="font-headline text-headline-sm text-iron-red tabular-nums">#<?= e($r['Receipt_no']) ?></p>
            </div>
        </header>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="min-w-0 break-words">
                <p class="font-label text-label-md uppercase text-[#52525B]">Billed to</p>
                <p class="font-title text-title-lg"><?= e($r['Member_Name']) ?></p>
                <p class="font-body text-body-sm text-[#52525B]"><?= e($r['Member_Email']) ?> · Member ID <?= e($r['Member_ID']) ?></p>
            </div>
            <div class="sm:text-right">
                <p class="font-label text-label-md uppercase text-[#52525B]">Payment date</p>
                <p class="font-title text-title-md tabular-nums"><?= e(date('j M Y', strtotime($r['Date_of_purchase']))) ?></p>
                <p class="font-body text-body-sm text-[#52525B]">Issued <?= e(date('j M Y', strtotime($r['Date_of_creation']))) ?> by <?= e($r['Issued_By'] ?? '—') ?></p>
            </div>
        </div>
        <table class="w-full text-left rounded-md border border-black/10">
            <thead class="bg-black/[0.03] border-b border-black/10">
                <tr><th scope="col" class="px-4 py-3 font-label text-label-md uppercase text-[#52525B]">Description</th><th scope="col" class="px-4 py-3 font-label text-label-md uppercase text-[#52525B]">Valid</th><th scope="col" class="px-4 py-3 font-label text-label-md uppercase text-[#52525B] text-right">Amount</th></tr>
            </thead>
            <tbody>
                <tr><td class="px-4 py-4 font-title text-title-md"><?= e($r['Plan_Name']) ?> <span class="font-body text-body-sm text-[#52525B]">(<?= e($r['Duration']) ?> days)</span></td><td class="px-4 py-4 text-body-md text-[#52525B] tabular-nums">until <?= e($validUntil) ?></td><td class="px-4 py-4 font-title text-title-md text-right tabular-nums">৳<?= number_format((float) $r['Amount_paid'], 2) ?></td></tr>
            </tbody>
        </table>
        <footer class="flex items-center justify-between pt-4 border-t border-black/10">
            <span class="font-headline text-headline-sm uppercase text-[#52525B]"><?= $r['Voided_on'] ? 'Voided ' . e(date('j M Y', strtotime($r['Voided_on']))) : 'Total paid' ?></span>
            <span class="font-display text-display-lg text-iron-red tabular-nums <?= $r['Voided_on'] ? 'line-through' : '' ?>">৳<?= number_format((float) $r['Amount_paid']) ?></span>
        </footer>
    </article>
</main>
</body>
</html>
