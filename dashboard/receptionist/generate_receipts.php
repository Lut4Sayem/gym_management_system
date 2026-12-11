<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

$receptionist_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = (int) ($_POST['member_id'] ?? 0);
    $plan_id = (int) ($_POST['plan_id'] ?? 0);
    $amount_paid = (float) ($_POST['amount_paid'] ?? 0);
    $date_of_purchase = $_POST['date_of_purchase'] ?? '';
    $today = date('Y-m-d');

    $date_ok = DateTime::createFromFormat('Y-m-d', $date_of_purchase) !== false;

    if ($member_id <= 0 || $plan_id <= 0) {
        $error = 'Pick a member and a plan.';
    } elseif ($amount_paid <= 0) {
        $error = 'Amount paid must be more than zero.';
    } elseif (!$date_ok || $date_of_purchase > $today) {
        $error = 'Purchase date must be a real date, not in the future.';
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO receipt (Member_id, Generated_by, Plan_id, Amount_paid, Date_of_creation, Date_of_purchase) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidss", $member_id, $receptionist_id, $plan_id, $amount_paid, $today, $date_of_purchase);
            $stmt->execute();
            $receipt_no = $stmt->insert_id;

            // The paid plan becomes the member's current plan (shown on their dashboard).
            $stmt = $conn->prepare("DELETE FROM uses WHERE Member_ID = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $stmt = $conn->prepare("INSERT INTO uses (Plan_ID, Member_ID) VALUES (?, ?)");
            $stmt->bind_param("ii", $plan_id, $member_id);
            $stmt->execute();

            $conn->commit();
            $_SESSION['success_message'] = "Receipt #$receipt_no generated.";
            header('Location: generate_receipts.php');
            exit();
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $error = 'Could not generate receipt: ' . $ex->getMessage();
        }
    }
}

$members = $conn->query("SELECT u.ID, u.Name, u.Email FROM user u JOIN member m ON m.Member_ID = u.ID ORDER BY u.Name");
$plans = $conn->query("SELECT Plan_id, Name, Duration, Amount FROM membership_plan ORDER BY Duration");
$receipts = $conn->query("
    SELECT r.Receipt_no, u.Name AS Member_Name, mp.Name AS Plan_Name, r.Amount_paid,
           r.Date_of_purchase, r.Date_of_creation, g.Name AS Issued_By
    FROM receipt r
    JOIN user u ON r.Member_id = u.ID
    JOIN membership_plan mp ON r.Plan_id = mp.Plan_id
    LEFT JOIN user g ON r.Generated_by = g.ID
    ORDER BY r.Receipt_no DESC
    LIMIT 50
");

$selected_member = (int) ($_POST['member_id'] ?? $_GET['member_id'] ?? 0);
$selected_plan = (int) ($_POST['plan_id'] ?? $_GET['plan_id'] ?? 0);
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$memberRows = $members->fetch_all(MYSQLI_ASSOC);
$planRows = $plans->fetch_all(MYSQLI_ASSOC);
$me = current_user_name($conn);

app_start('Generate Receipt', 'Generate Receipt', $me);
page_title('Payments', 'Generate', 'Receipt');
alerts($success, $error);
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <section class="lg:col-span-5 <?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex items-center gap-2 pb-3 border-b border-outline">
            <?= icon('receipt_long', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Payment Details</h2>
        </div>
        <form method="POST" class="flex flex-col gap-4" id="receiptForm">
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Member</span>
                <select name="member_id" id="receiptMember" class="field" required>
                    <option value="">Select member</option>
                    <?php foreach ($memberRows as $m): ?>
                        <option value="<?= e($m['ID']) ?>" data-email="<?= e($m['Email']) ?>" <?= $selected_member === (int) $m['ID'] ? 'selected' : '' ?>><?= e($m['Name']) ?> (ID <?= e($m['ID']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Membership plan</span>
                <select name="plan_id" id="receiptPlan" class="field" onchange="updateAmount(this)" required>
                    <option value="">Select plan</option>
                    <?php foreach ($planRows as $p): ?>
                        <option value="<?= e($p['Plan_id']) ?>" data-amount="<?= e($p['Amount']) ?>" data-days="<?= e($p['Duration']) ?>" <?= $selected_plan === (int) $p['Plan_id'] ? 'selected' : '' ?>><?= e($p['Name']) ?> (৳<?= number_format((float) $p['Amount']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
            <div class="grid grid-cols-2 gap-4">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Amount paid (৳)</span>
                    <input type="number" step="0.01" min="0.01" name="amount_paid" id="amount_paid" class="field tabular-nums" value="<?= e($_POST['amount_paid'] ?? '') ?>" required></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Date of purchase</span>
                    <input type="date" name="date_of_purchase" id="receiptDate" class="field tabular-nums" max="<?= date('Y-m-d') ?>" value="<?= e($_POST['date_of_purchase'] ?? date('Y-m-d')) ?>" required></label>
            </div>
            <button type="submit" class="mt-2 w-full <?= BTN ?>"><?= icon('check_circle', 'text-title-lg') ?> Generate Receipt</button>
        </form>
    </section>

    <section class="lg:col-span-7 rounded-card bg-surface-white text-on-surface-white p-8 lg:p-10 flex flex-col gap-6" aria-label="Receipt preview">
        <div class="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-black/10">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-md bg-iron-red flex items-center justify-center"><?= icon('fitness_center', 'text-on-primary text-headline-sm') ?></span>
                <div>
                    <p class="font-display text-headline-md uppercase tracking-wider">IRONHOUSE <span class="text-iron-red">GYM</span></p>
                    <p class="font-body text-body-sm text-[#52525B]">Banani, Dhaka</p>
                </div>
            </div>
            <div class="text-right">
                <p class="font-label text-label-md uppercase text-[#52525B]">Official receipt</p>
                <p class="font-headline text-headline-sm text-iron-red">Preview</p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-6">
            <div>
                <p class="font-label text-label-md uppercase text-[#52525B]">Billed to</p>
                <p id="previewName" class="font-title text-title-lg">Select a member</p>
                <p id="previewEmail" class="font-body text-body-sm text-[#52525B]"></p>
            </div>
            <div class="text-right">
                <p class="font-label text-label-md uppercase text-[#52525B]">Payment date</p>
                <p id="previewDate" class="font-title text-title-md tabular-nums"></p>
                <p class="font-body text-body-sm text-[#52525B]">Issued by <?= e($me) ?></p>
            </div>
        </div>
        <div class="rounded-md border border-black/10 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-black/[0.03] border-b border-black/10">
                    <tr><th scope="col" class="px-4 py-3 font-label text-label-md uppercase text-[#52525B]">Description</th><th scope="col" class="px-4 py-3 font-label text-label-md uppercase text-[#52525B]">Duration</th><th scope="col" class="px-4 py-3 font-label text-label-md uppercase text-[#52525B] text-right">Amount</th></tr>
                </thead>
                <tbody>
                    <tr><td id="previewPlan" class="px-4 py-4 font-title text-title-md">Select a plan</td><td id="previewDays" class="px-4 py-4 text-body-md text-[#52525B] tabular-nums"></td><td id="previewRowAmount" class="px-4 py-4 font-title text-title-md text-right tabular-nums"></td></tr>
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between pt-4 border-t border-black/10">
            <span class="font-headline text-headline-sm uppercase text-[#52525B]">Total paid</span>
            <span id="previewTotal" class="font-display text-display-lg text-iron-red tabular-nums">৳0</span>
        </div>
    </section>
</div>

<section class="<?= CARD ?> overflow-hidden">
    <div class="px-6 py-4 border-b border-outline"><h2 class="font-headline text-headline-sm uppercase text-on-surface">Recent Receipts</h2></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-high border-b border-outline">
                <tr><th scope="col" class="<?= TH ?>">Receipt #</th><th scope="col" class="<?= TH ?>">Member</th><th scope="col" class="<?= TH ?>">Plan</th><th scope="col" class="<?= TH ?> text-right">Amount</th><th scope="col" class="<?= TH ?>">Purchased</th><th scope="col" class="<?= TH ?>">Created</th><th scope="col" class="<?= TH ?>">Issued by</th></tr>
            </thead>
            <tbody class="divide-y divide-outline">
                <?php if ($receipts->num_rows === 0): ?><tr><td colspan="7" class="<?= TD ?> text-on-surface-muted">No receipts yet.</td></tr><?php endif; ?>
                <?php while ($r = $receipts->fetch_assoc()): ?>
                    <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                        <td class="<?= TD ?> font-label text-iron-red-text tabular-nums">#<?= e($r['Receipt_no']) ?></td>
                        <td class="<?= TD ?> font-title text-title-md"><?= e($r['Member_Name']) ?></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($r['Plan_Name']) ?></td>
                        <td class="<?= TD ?> text-right font-label tabular-nums">৳<?= number_format((float) $r['Amount_paid']) ?></td>
                        <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= e($r['Date_of_purchase']) ?></td>
                        <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= e($r['Date_of_creation']) ?></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($r['Issued_By'] ?? '—') ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>
<?php app_end();
