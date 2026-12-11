<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

const ENQUIRY_STATUSES = ['New', 'Contacted', 'Joined', 'Closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enquiry_id'])) {
    $id = (int) $_POST['enquiry_id'];
    $status = $_POST['status'] ?? '';
    if (in_array($status, ENQUIRY_STATUSES, true)) {
        $stmt = $conn->prepare("UPDATE enquiry SET Status = ? WHERE Enquiry_ID = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $_SESSION['success_message'] = 'Enquiry updated.';
    }
    header('Location: enquiries.php');
    exit();
}

$enquiries = $conn->query("
    SELECT e.*, mp.Name AS Plan_Name
    FROM enquiry e LEFT JOIN membership_plan mp ON mp.Plan_id = e.Plan_id
    ORDER BY e.Status = 'New' DESC, e.Created_at DESC
")->fetch_all(MYSQLI_ASSOC);
$open = count(array_filter($enquiries, fn($e) => $e['Status'] === 'New'));

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
app_start('Enquiries', 'Enquiries', current_user_name($conn));
page_title('From the website', 'Enquiries &', 'Requests', pill($open . ' new'));
alerts($success);
?>
<section <?= fill_row(count($enquiries), [1, 1, 2, 2]) ?>>
    <?php if (!$enquiries): ?><p class="<?= CARD ?> p-6 text-on-surface-muted">No enquiries yet.</p><?php endif; ?>
    <?php foreach ($enquiries as $q): $renewal = $q['Member_ID'] !== null; ?>
        <article class="<?= CARD ?> p-6 flex flex-col gap-4 <?= $q['Status'] === 'New' ? 'border-iron-red/50' : '' ?>">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-label text-label-md uppercase tracking-widest <?= $renewal ? 'text-iron-red-text' : 'text-on-surface-muted' ?>"><?= $renewal ? 'Renewal request' : 'New enquiry' ?> · <?= e(date('j M, H:i', strtotime($q['Created_at']))) ?></p>
                    <h2 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($q['Name']) ?></h2>
                </div>
                <?= chip($q['Status']) ?>
            </div>
            <dl class="flex flex-wrap gap-x-10 gap-y-3 font-body text-body-md">
                <?php if ($q['Phone'] !== ''): ?><div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Phone</dt><dd><a href="tel:<?= e($q['Phone']) ?>" class="hover:text-iron-red-text"><?= e($q['Phone']) ?></a></dd></div><?php endif; ?>
                <?php if ($q['Email']): ?><div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Email</dt><dd class="break-all"><a href="mailto:<?= e($q['Email']) ?>" class="hover:text-iron-red-text"><?= e($q['Email']) ?></a></dd></div><?php endif; ?>
                <div><dt class="font-label text-label-sm uppercase text-on-surface-muted">Plan</dt><dd><?= e($q['Plan_Name'] ?? 'Not sure yet') ?></dd></div>
            </dl>
            <?php if ($q['Message']): ?><p class="font-body text-body-md text-on-surface-muted border-l-2 border-iron-red pl-3"><?= nl2br(e($q['Message'])) ?></p><?php endif; ?>
            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-outline">
                <?php if ($renewal): ?>
                    <a href="generate_receipts.php?member_id=<?= e($q['Member_ID']) ?>&plan_id=<?= e($q['Plan_id'] ?? '') ?>" class="<?= BTN ?> px-4 py-2"><?= icon('autorenew', 'text-body-lg') ?> Renew</a>
                <?php elseif ($q['Status'] !== 'Joined'): ?>
                    <a href="register_member.php?enquiry=<?= e($q['Enquiry_ID']) ?>" class="<?= BTN ?> px-4 py-2"><?= icon('person_add', 'text-body-lg') ?> Register</a>
                <?php endif; ?>
                <form method="POST" class="flex items-center gap-2 ml-auto">
                    <input type="hidden" name="enquiry_id" value="<?= e($q['Enquiry_ID']) ?>">
                    <label class="sr-only" for="st<?= e($q['Enquiry_ID']) ?>">Status</label>
                    <select id="st<?= e($q['Enquiry_ID']) ?>" name="status" class="field !w-36 !py-2" onchange="this.form.submit()">
                        <?php foreach (ENQUIRY_STATUSES as $st): ?><option <?= $st === $q['Status'] ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                    </select>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php app_end();
