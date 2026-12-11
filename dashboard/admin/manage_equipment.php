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
            $stmt = $conn->prepare("DELETE FROM gym_equipment WHERE Equipment_ID = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Equipment deleted.';
            header('Location: manage_equipment.php');
            exit();
        }

        $id = (int) ($_POST['equipment_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $quantity = (int) ($_POST['quantity'] ?? -1);
        $condition = trim($_POST['condition'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($id <= 0 || $name === '' || $type === '' || $condition === '') {
            $error = 'ID, name, type and condition are required.';
        } elseif ($quantity < 0) {
            $error = 'Quantity can\'t be negative.';
        } elseif (isset($_POST['update'])) {
            $stmt = $conn->prepare("UPDATE gym_equipment SET Name=?, Type=?, Quantity=?, `Condition`=?, Description=?, Admin_id=? WHERE Equipment_ID=?");
            $stmt->bind_param("ssissii", $name, $type, $quantity, $condition, $description, $admin_id, $id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Equipment updated.';
            header('Location: manage_equipment.php');
            exit();
        } else {
            $stmt = $conn->prepare("INSERT INTO gym_equipment (Equipment_ID, Name, Type, Quantity, `Condition`, Description, Admin_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ississi", $id, $name, $type, $quantity, $condition, $description, $admin_id);
            $stmt->execute();
            $_SESSION['success_message'] = 'Equipment added.';
            header('Location: manage_equipment.php');
            exit();
        }
    } catch (mysqli_sql_exception $ex) {
        $error = $ex->getCode() === 1062 ? 'An item with that Equipment ID already exists.' : 'Database error: ' . $ex->getMessage();
    }
}

$edit_row = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM gym_equipment WHERE Equipment_ID = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_row = $stmt->get_result()->fetch_assoc();
}
// Keep what the user typed if the save failed.
$form = $error ? [
    'Equipment_ID' => $_POST['equipment_id'] ?? '', 'Name' => $_POST['name'] ?? '', 'Type' => $_POST['type'] ?? '',
    'Quantity' => $_POST['quantity'] ?? '', 'Condition' => $_POST['condition'] ?? '', 'Description' => $_POST['description'] ?? '',
] : ($edit_row ?? []);
$editing = $edit_row !== null || ($error && isset($_POST['update']));

$equipment = $conn->query("SELECT * FROM gym_equipment ORDER BY Equipment_ID");

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$total = (int) $conn->query("SELECT COALESCE(SUM(Quantity), 0) FROM gym_equipment")->fetch_row()[0];
$conditions = ['New', 'Excellent', 'Good', 'Fair', 'Poor'];

app_start('Equipment', 'Equipment', current_user_name($conn));
page_title('Inventory control', 'Gym', 'Equipment', pill("$total total items"));
alerts($success, $error);
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    <section <?= fill_row($equipment->num_rows, [1, 2, 2, 2], '1.5rem', 'lg:col-span-8') ?>>
        <?php if ($equipment->num_rows === 0): ?>
            <p class="<?= CARD ?> p-6 text-on-surface-muted sm:col-span-2">No equipment yet. Add the first item with the form.</p>
        <?php endif; ?>
        <?php while ($row = $equipment->fetch_assoc()): $src = img(equipment_img_key($row['Name']), '../../'); ?>
            <article class="<?= CARD ?> overflow-hidden flex flex-col">
                <?php if ($src): ?>
                    <img src="<?= e($src) ?>" alt="" loading="lazy" class="w-full h-44 object-cover">
                <?php else: ?>
                    <div class="w-full h-44 bg-surface-container-high flex items-center justify-center"><?= icon('fitness_center', 'text-outline-strong text-[56px]') ?></div>
                <?php endif; ?>
                <div class="p-5 flex flex-col gap-4 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($row['Name']) ?></h2>
                            <p class="font-body text-body-sm text-on-surface-muted"><?= e($row['Type']) ?> · Qty <span class="tabular-nums text-on-surface"><?= e($row['Quantity']) ?></span> · #<?= e($row['Equipment_ID']) ?></p>
                        </div>
                        <?= chip((string) $row['Condition']) ?>
                    </div>
                    <?php if ($row['Description']): ?><p class="font-body text-body-sm text-on-surface-muted"><?= e($row['Description']) ?></p><?php endif; ?>
                    <div class="flex items-center gap-3 pt-3 mt-auto border-t border-outline">
                        <a href="?edit=<?= e($row['Equipment_ID']) ?>" class="flex-1 <?= BTN_GHOST ?>"><?= icon('edit', 'text-iron-red text-body-lg') ?> Edit</a>
                        <form method="POST" class="flex-1 flex" onsubmit="return confirmDelete('equipment')">
                            <input type="hidden" name="delete_id" value="<?= e($row['Equipment_ID']) ?>">
                            <button type="submit" class="flex-1 <?= BTN_GHOST ?>"><?= icon('delete', 'text-iron-red text-body-lg') ?> Delete</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    </section>

    <aside class="lg:col-span-4 <?= CARD ?> p-6 flex flex-col gap-5 lg:sticky lg:top-8">
        <div class="flex items-center gap-2 pb-3 border-b border-outline">
            <?= icon($editing ? 'edit' : 'add_circle', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface"><?= $editing ? 'Edit Equipment' : 'Add Equipment' ?></h2>
        </div>
        <form method="POST" class="flex flex-col gap-4">
            <div class="grid grid-cols-2 gap-4">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Equipment ID</span>
                    <input type="number" name="equipment_id" min="1" class="field tabular-nums" required value="<?= e($form['Equipment_ID'] ?? '') ?>" <?= $editing ? 'readonly' : '' ?>></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Quantity</span>
                    <input type="number" name="quantity" min="0" class="field tabular-nums" required value="<?= e($form['Quantity'] ?? '') ?>"></label>
            </div>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Name</span>
                <input type="text" name="name" class="field" required placeholder="e.g. Pull Up Bar" value="<?= e($form['Name'] ?? '') ?>"></label>
            <div class="grid grid-cols-2 gap-4">
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Type</span>
                    <input type="text" name="type" list="types" class="field" required placeholder="Cardio" value="<?= e($form['Type'] ?? '') ?>">
                    <datalist id="types"><option value="Cardio"><option value="Strength"><option value="Weights"><option value="Conditioning"></datalist></label>
                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Condition</span>
                    <select name="condition" class="field" required>
                        <?php $cur = $form['Condition'] ?? 'New';
                        foreach (in_array($cur, $conditions, true) ? $conditions : array_merge([$cur], $conditions) as $c): ?>
                            <option <?= $c === $cur ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select></label>
            </div>
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Description</span>
                <textarea name="description" rows="3" class="field" placeholder="Short note about the item"><?= e($form['Description'] ?? '') ?></textarea></label>
            <?php if ($editing): ?>
                <button type="submit" name="update" class="mt-2 w-full <?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Update Equipment</button>
                <a href="manage_equipment.php" class="w-full <?= BTN_GHOST ?> py-3">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add" class="mt-2 w-full <?= BTN ?>"><?= icon('add', 'text-title-lg') ?> Add Equipment</button>
            <?php endif; ?>
        </form>
    </aside>
</div>
<?php app_end();
