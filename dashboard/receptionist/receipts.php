<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
    $no = (int) $_POST['void_id'];
    $today = date('Y-m-d');
    $stmt = $conn->prepare("UPDATE receipt SET Voided_on = ? WHERE Receipt_no = ? AND Voided_on IS NULL");
    $stmt->bind_param("si", $today, $no);
    $stmt->execute();
    $_SESSION['success_message'] = "Receipt #$no voided.";
    header('Location: receipts.php');
    exit();
}

$receipts = $conn->query(RECEIPTS_SQL . " ORDER BY r.Receipt_no DESC")->fetch_all(MYSQLI_ASSOC);
$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
app_start('Receipts', 'Receipts', current_user_name($conn));
page_title('Payments', 'All', 'Receipts', '<label class="relative flex items-center w-full sm:w-80">' . icon('search', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') . '<span class="sr-only">Search receipts</span><input type="search" data-search-target="#receiptBox" placeholder="Search receipt #, member, plan" class="field pl-11"></label>');
alerts($success);
?>
<section id="receiptBox" class="<?= CARD ?> overflow-hidden">
    <?php receipts_table($receipts, true); ?>
    <p data-no-match hidden class="px-6 py-5 text-on-surface-muted border-t border-outline">No receipt matches that search.</p>
</section>
<p class="font-body text-body-sm text-on-surface-muted">Voiding keeps the record but stops it counting towards revenue and membership validity. Use it for mistakes and refunds.</p>
<?php app_end();
