<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Admin');

$admin_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['delete_id'])) {
            $id = (int) $_POST['delete_id'];
            $stmt = $conn->prepare("DELETE FROM membership_plan WHERE Plan_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Plan deleted.';
            header('Location: manage_membership_plan.php');
            exit();
        }

        $id = (int) ($_POST['plan_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $duration = (int) ($_POST['duration'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);

        if ($id <= 0 || $name === '') {
            $error = 'Plan ID and name are required.';
        } elseif ($duration <= 0 || $amount <= 0) {
            $error = 'Duration and amount must be more than zero.';
        } elseif (isset($_POST['update'])) {
            $stmt = $conn->prepare("UPDATE membership_plan SET Name=?, Duration=?, Amount=?, Created_by=? WHERE Plan_id=?");
            $stmt->bind_param("sidii", $name, $duration, $amount, $admin_id, $id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Plan updated.';
            header('Location: manage_membership_plan.php');
            exit();
        } else {
            $stmt = $conn->prepare("INSERT INTO membership_plan (Plan_id, Name, Duration, Amount, Created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isidi", $id, $name, $duration, $amount, $admin_id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Plan added.';
            header('Location: manage_membership_plan.php');
            exit();
        }
    } catch (mysqli_sql_exception $ex) {
        $error = match ($ex->getCode()) {
            1062 => 'A plan with that ID already exists.',
            1451 => 'This plan is in use (members or receipts point to it), so it can\'t be deleted.',
            default => 'Database error: ' . $ex->getMessage(),
        };
    }
}

$edit_plan = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM membership_plan WHERE Plan_id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_plan = $stmt->get_result()->fetch_assoc();
}
$form = ($error && !isset($_POST['delete_id'])) ? [
    'Plan_id' => $_POST['plan_id'] ?? '', 'Name' => $_POST['name'] ?? '',
    'Duration' => $_POST['duration'] ?? '', 'Amount' => $_POST['amount'] ?? '',
] : ($edit_plan ?? []);
$editing = $edit_plan !== null || ($error && isset($_POST['update']));

$plans = $conn->query("
    SELECT mp.*, (SELECT COUNT(*) FROM uses u WHERE u.Plan_ID = mp.Plan_id) AS member_count
    FROM membership_plan mp ORDER BY mp.Duration
");

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$planRows = $plans->fetch_all(MYSQLI_ASSOC);
$bestId = count($planRows) > 2 ? $planRows[count($planRows) - 2]['Plan_id'] : null;

app_start('Membership Plans', 'Membership Plans', current_user_name($conn));
page_title('Pricing tiers', 'Membership', 'Plans', pill(count($planRows) . ' plans'));
alerts($success, $error);
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <section class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-6 items-stretch">
        <?php if (!$planRows): ?>
            <p class="<?= CARD ?> p-6 text-on-surface-muted sm:col-span-2">No plans yet. Add the first one with the form.</p>
        <?php endif; ?>
        <?php foreach ($planRows as $p): $best = $p['Plan_id'] === $bestId; ?>
            <article class="rounded-card bg-surface-container <?= $best ? 'border-2 border-iron-red' : 'border border-outline' ?> p-6 flex flex-col justify-between gap-6">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-label text-label-md uppercase text-on-surface-muted tabular-nums"><?= e($p['Duration']) ?> days · #<?= e($p['Plan_id']) ?></span>
                        <?php if ($best): ?><span class="rounded-full bg-iron-red text-on-primary px-3 py-0.5 font-label text-label-md">Best value</span><?php endif; ?>
                    </div>
                    <h2 class="font-headline text-headline-md uppercase text-on-surface"><?= e($p['Name']) ?></h2>
                    <p class="font-display text-display-lg tabular-nums pt-2 <?= $best ? 'text-iron-red' : 'text-on-surface' ?>">৳<?= number_format((float) $p['Amount']) ?></p>
                    <p class="font-body text-body-sm text-on-surface-muted flex items-center gap-1.5"><?= icon('groups', 'text-iron-red text-body-lg') ?> <?= e($p['member_count']) ?> member<?= $p['member_count'] == 1 ? '' : 's' ?> on this plan</p>
                </div>
                <div class="flex items-center gap-3 pt-4 border-t border-outline">
                    <a href="?edit=<?= e($p['Plan_id']) ?>" class="flex-1 <?= BTN_GHOST ?> py-2.5"><?= icon('edit', 'text-iron-red text-body-lg') ?> Edit</a>
                    <form method="POST" class="flex-1 flex" onsubmit="return confirmDelete('plan')">
                        <input type="hidden" name="delete_id" value="<?= e($p['Plan_id']) ?>">
                        <button type="submit" class="flex-1 <?= BTN_GHOST ?> py-2.5"><?= icon('delete', 'text-iron-red text-body-lg') ?> Delete</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <aside class="lg:col-span-4 <?= CARD ?> p-6 flex flex-col gap-5 lg:sticky lg:top-8">
        <div class="flex items-center gap-2 pb-3 border-b border-outline">
            <?= icon($editing ? 'edit' : 'add_circle', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface"><?= $editing ? 'Update Plan' : 'Add Plan' ?></h2>
        </div>
        <form method="POST" class="flex flex-col gap-4">
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Plan ID</span>
                <input type="number" name="plan_id" min="1" class="field tabular-nums" required value="<?= e($form['Plan_id'] ?? '') ?>" <?= $editing ? 'readonly' : '' ?>></label>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Name</span>
                <input type="text" name="name" class="field" required placeholder="e.g. 2 Month Plan" value="<?= e($form['Name'] ?? '') ?>"></label>
            <div class="grid grid-cols-2 gap-4">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Duration (days)</span>
                    <input type="number" name="duration" min="1" class="field tabular-nums" required value="<?= e($form['Duration'] ?? '') ?>"></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Amount (৳)</span>
                    <input type="number" step="0.01" min="0.01" name="amount" class="field tabular-nums" required value="<?= e($form['Amount'] ?? '') ?>"></label>
            </div>
            <?php if ($editing): ?>
                <button type="submit" name="update" class="mt-2 w-full <?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Update Plan</button>
                <a href="manage_membership_plan.php" class="w-full <?= BTN_GHOST ?> py-3">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add" class="mt-2 w-full <?= BTN ?>"><?= icon('add', 'text-title-lg') ?> Add Plan</button>
            <?php endif; ?>
        </form>
    </aside>
</div>
<?php app_end();
