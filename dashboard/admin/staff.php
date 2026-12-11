<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Admin');

$error = '';

// Validates the shared account fields plus the role fields. Returns [error, values].
function staff_input(string $role, bool $isNew): array
{
    $v = [
        'name' => trim($_POST['name'] ?? ''), 'email' => trim($_POST['email'] ?? ''), 'age' => (int) ($_POST['age'] ?? 0),
        'gender' => $_POST['gender'] ?? '', 'address' => trim($_POST['address'] ?? ''), 'password' => $_POST['password'] ?? '',
        'wage' => (float) ($_POST['wage'] ?? 0), 'start' => $_POST['shift_start'] ?? '', 'end' => $_POST['shift_end'] ?? '',
        'salary' => (float) ($_POST['salary'] ?? 0),
    ];
    if ($v['name'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) return ['Please enter a name and a valid email.', $v];
    if ($v['age'] < 16 || $v['age'] > 100) return ['Age must be between 16 and 100.', $v];
    if (!in_array($v['gender'], ['Male', 'Female', 'Other'], true)) return ['Please pick a gender.', $v];
    if (($isNew || $v['password'] !== '') && strlen($v['password']) < 6) return ['Password must be at least 6 characters.', $v];
    if ($role === 'Trainer') {
        if ($v['wage'] <= 0) return ['Hourly rate must be more than zero.', $v];
        if (!preg_match('/^\d{2}:\d{2}$/', $v['start']) || !preg_match('/^\d{2}:\d{2}$/', $v['end']) || $v['start'] >= $v['end']) return ['The shift must end after it starts.', $v];
    } elseif ($v['salary'] <= 0) {
        return ['Salary must be more than zero.', $v];
    }
    return ['', $v];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = ($_POST['role'] ?? '') === 'Trainer' ? 'Trainer' : 'Receptionist';
    try {
        if (isset($_POST['delete_id'])) {
            $id = (int) $_POST['delete_id'];
            $conn->begin_transaction();
            $stmt = $conn->prepare($role === 'Trainer' ? "DELETE FROM trainer WHERE Trainer_ID = ?" : "DELETE FROM receptionist WHERE Receptionist_ID = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt = $conn->prepare("DELETE FROM user WHERE ID = ? AND User_type = ?");
            $stmt->bind_param("is", $id, $role);
            $stmt->execute();
            $conn->commit();
            $_SESSION['success_message'] = 'Staff member removed.';
            header('Location: staff.php');
            exit();
        }

        $id = (int) ($_POST['staff_id'] ?? 0);
        [$error, $v] = staff_input($role, $id === 0);
        if ($error === '') {
            $conn->begin_transaction();
            if ($id === 0) {
                $hash = password_hash($v['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO user (Name, Email, Age, Gender, Address, Password, User_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssissss", $v['name'], $v['email'], $v['age'], $v['gender'], $v['address'], $hash, $role);
                $stmt->execute();
                $id = $stmt->insert_id;
                if ($role === 'Trainer') {
                    $stmt = $conn->prepare("INSERT INTO trainer (Trainer_ID, Hourly_wage, Shift_start, Shift_end) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("idss", $id, $v['wage'], $v['start'], $v['end']);
                } else {
                    $stmt = $conn->prepare("INSERT INTO receptionist (Receptionist_ID, Salary) VALUES (?, ?)");
                    $stmt->bind_param("id", $id, $v['salary']);
                }
                $stmt->execute();
                $msg = ($role === 'Trainer' ? 'Trainer' : 'Front desk staff') . ' added. They can log in with the email and password you set.';
            } else {
                $stmt = $conn->prepare("UPDATE user SET Name=?, Email=?, Age=?, Gender=?, Address=? WHERE ID=? AND User_type=?");
                $stmt->bind_param("ssissis", $v['name'], $v['email'], $v['age'], $v['gender'], $v['address'], $id, $role);
                $stmt->execute();
                if ($v['password'] !== '') {
                    $hash = password_hash($v['password'], PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE user SET Password=? WHERE ID=? AND User_type=?");
                    $stmt->bind_param("sis", $hash, $id, $role);
                    $stmt->execute();
                }
                if ($role === 'Trainer') {
                    $stmt = $conn->prepare("UPDATE trainer SET Hourly_wage=?, Shift_start=?, Shift_end=? WHERE Trainer_ID=?");
                    $stmt->bind_param("dssi", $v['wage'], $v['start'], $v['end'], $id);
                } else {
                    $stmt = $conn->prepare("UPDATE receptionist SET Salary=? WHERE Receptionist_ID=?");
                    $stmt->bind_param("di", $v['salary'], $id);
                }
                $stmt->execute();
                $msg = 'Staff details updated.';
            }
            $conn->commit();
            $_SESSION['success_message'] = $msg;
            header('Location: staff.php');
            exit();
        }
    } catch (mysqli_sql_exception $ex) {
        $conn->rollback();
        $error = match ($ex->getCode()) {
            1062 => 'That email is already used by another account.',
            1451 => 'This person has records (members, measurements, sessions or receipts) linked to them, so they can\'t be removed. Reassign their members first.',
            default => 'Could not save: ' . $ex->getMessage(),
        };
    }
}

$trainers = $conn->query("
    SELECT u.*, t.Hourly_wage, t.Shift_start, t.Shift_end, (SELECT COUNT(*) FROM trains tr WHERE tr.Trainer_ID = t.Trainer_ID) AS Members
    FROM trainer t JOIN user u ON u.ID = t.Trainer_ID ORDER BY t.Shift_start, u.Name
")->fetch_all(MYSQLI_ASSOC);
$desk = $conn->query("
    SELECT u.*, r.Salary, (SELECT COUNT(*) FROM receipt rc WHERE rc.Generated_by = r.Receptionist_ID) AS Receipts
    FROM receptionist r JOIN user u ON u.ID = r.Receptionist_ID ORDER BY u.Name
")->fetch_all(MYSQLI_ASSOC);

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);
$newRole = ($_POST['role'] ?? 'Trainer') === 'Receptionist' && !isset($_POST['staff_id']) ? 'Receptionist' : 'Trainer';

// Fields shared by the add form and each edit row.
function account_fields(array $u, bool $isNew): void
{ ?>
    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Name</span><input type="text" name="name" class="field" value="<?= e($u['Name'] ?? '') ?>" required></label>
    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Email</span><input type="email" name="email" class="field" value="<?= e($u['Email'] ?? '') ?>" required></label>
    <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Age</span><input type="number" name="age" min="16" max="100" class="field tabular-nums" value="<?= e($u['Age'] ?? '') ?>" required></label>
        <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Gender</span>
            <select name="gender" class="field" required><?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= ($u['Gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Address</span><input type="text" name="address" class="field" value="<?= e($u['Address'] ?? '') ?>"></label>
    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md"><?= $isNew ? 'Password' : 'New password (blank keeps it)' ?></span><input type="password" name="password" minlength="6" class="field" autocomplete="new-password" <?= $isNew ? 'required' : '' ?>></label>
<?php }

function trainer_fields(array $u): void
{ ?>
    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Hourly rate (৳)</span><input type="number" name="wage" min="1" step="0.01" class="field tabular-nums" value="<?= e($u['Hourly_wage'] ?? '') ?>" required></label>
    <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Shift starts</span><input type="time" name="shift_start" class="field tabular-nums" value="<?= e(substr($u['Shift_start'] ?? '', 0, 5)) ?>" required></label>
        <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Shift ends</span><input type="time" name="shift_end" class="field tabular-nums" value="<?= e(substr($u['Shift_end'] ?? '', 0, 5)) ?>" required></label>
    </div>
<?php }

function salary_field(array $u): void
{ ?>
    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Monthly salary (৳)</span><input type="number" name="salary" min="1" step="0.01" class="field tabular-nums" value="<?= e($u['Salary'] ?? '') ?>" required></label>
<?php }

function staff_actions(array $u, string $role, string $label): void
{ ?>
    <span class="flex justify-end gap-2">
        <button type="button" data-toggle="edit_<?= e($u['ID']) ?>" aria-expanded="false" class="<?= BTN_GHOST ?>"><?= icon('edit', 'text-iron-red text-body-lg') ?> Edit</button>
        <form method="POST" onsubmit="return confirmDelete('<?= $label ?>')">
            <input type="hidden" name="role" value="<?= $role ?>"><input type="hidden" name="delete_id" value="<?= e($u['ID']) ?>">
            <button type="submit" aria-label="Remove <?= e($u['Name']) ?>" class="<?= BTN_GHOST ?> px-3"><?= icon('delete', 'text-iron-red text-body-lg') ?></button>
        </form>
    </span>
<?php }

function edit_row(array $u, string $role, int $cols): void
{ ?>
    <tr id="edit_<?= e($u['ID']) ?>" hidden class="bg-surface-container-high">
        <td colspan="<?= $cols ?>" class="px-6 py-5">
            <form method="POST" onsubmit="return confirmUpdate('staff member')" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <input type="hidden" name="role" value="<?= $role ?>"><input type="hidden" name="staff_id" value="<?= e($u['ID']) ?>">
                <?php account_fields($u, false); $role === 'Trainer' ? trainer_fields($u) : salary_field($u); ?>
                <button type="submit" class="<?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Save</button>
            </form>
        </td>
    </tr>
<?php }

app_start('Staff', 'Staff', current_user_name($conn));
page_title('Team', 'Manage', 'Staff', pill(count($trainers) . ' trainers · ' . count($desk) . ' front desk'));
alerts($success, $error);
?>
<div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
    <div class="xl:col-span-8 flex flex-col gap-8 min-w-0">
        <section class="<?= CARD ?> overflow-hidden">
            <div class="px-6 py-4 border-b border-outline"><h2 class="font-headline text-headline-sm uppercase text-on-surface">Trainers</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-high border-b border-outline">
                        <tr><th scope="col" class="<?= TH ?>">Trainer</th><th scope="col" class="<?= TH ?>">Shift</th><th scope="col" class="<?= TH ?> text-right">Rate</th><th scope="col" class="<?= TH ?> text-right">Members</th><th scope="col" class="<?= TH ?> text-right">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-outline">
                        <?php foreach ($trainers as $t): ?>
                            <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                                <td class="<?= TD ?>"><span class="flex items-center gap-3"><?= avatar((int) $t['ID'], $t['Name']) ?><span><span class="block font-title text-title-md"><?= e($t['Name']) ?></span><span class="block text-body-sm text-on-surface-muted"><?= e($t['Email']) ?></span></span></span></td>
                                <td class="<?= TD ?> tabular-nums"><?= e(substr($t['Shift_start'], 0, 5)) ?>–<?= e(substr($t['Shift_end'], 0, 5)) ?></td>
                                <td class="<?= TD ?> text-right tabular-nums">৳<?= number_format((float) $t['Hourly_wage']) ?>/h</td>
                                <td class="<?= TD ?> text-right tabular-nums"><?= e($t['Members']) ?></td>
                                <td class="<?= TD ?>"><?php staff_actions($t, 'Trainer', 'trainer'); ?></td>
                            </tr>
                            <?php edit_row($t, 'Trainer', 5); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="<?= CARD ?> overflow-hidden">
            <div class="px-6 py-4 border-b border-outline"><h2 class="font-headline text-headline-sm uppercase text-on-surface">Front Desk</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-high border-b border-outline">
                        <tr><th scope="col" class="<?= TH ?>">Staff</th><th scope="col" class="<?= TH ?> text-right">Salary</th><th scope="col" class="<?= TH ?> text-right">Receipts issued</th><th scope="col" class="<?= TH ?> text-right">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-outline">
                        <?php foreach ($desk as $r): ?>
                            <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                                <td class="<?= TD ?>"><span class="flex items-center gap-3"><?= avatar((int) $r['ID'], $r['Name']) ?><span><span class="block font-title text-title-md"><?= e($r['Name']) ?></span><span class="block text-body-sm text-on-surface-muted"><?= e($r['Email']) ?></span></span></span></td>
                                <td class="<?= TD ?> text-right tabular-nums">৳<?= number_format((float) $r['Salary']) ?></td>
                                <td class="<?= TD ?> text-right tabular-nums"><?= e($r['Receipts']) ?></td>
                                <td class="<?= TD ?>"><?php staff_actions($r, 'Receptionist', 'staff member'); ?></td>
                            </tr>
                            <?php edit_row($r, 'Receptionist', 4); ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <aside class="xl:col-span-4 <?= CARD ?> p-6 flex flex-col gap-4 xl:sticky xl:top-8">
        <div class="flex items-center gap-2 pb-3 border-b border-outline"><?= icon('person_add', 'text-iron-red text-headline-sm') ?>
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Add Staff</h2></div>
        <form method="POST" class="flex flex-col gap-4">
            <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Role</span>
                <select name="role" id="staffRole" class="field">
                    <option value="Trainer" <?= $newRole === 'Trainer' ? 'selected' : '' ?>>Trainer</option>
                    <option value="Receptionist" <?= $newRole === 'Receptionist' ? 'selected' : '' ?>>Front desk</option>
                </select></label>
            <?php $prev = isset($_POST['staff_id']) || isset($_POST['delete_id']) ? [] : [
                'Name' => $_POST['name'] ?? '', 'Email' => $_POST['email'] ?? '', 'Age' => $_POST['age'] ?? '', 'Gender' => $_POST['gender'] ?? '',
                'Address' => $_POST['address'] ?? '', 'Hourly_wage' => $_POST['wage'] ?? '', 'Shift_start' => $_POST['shift_start'] ?? '',
                'Shift_end' => $_POST['shift_end'] ?? '', 'Salary' => $_POST['salary'] ?? ''];
            account_fields($prev, true); ?>
            <fieldset data-role-fields="Trainer" class="flex flex-col gap-4" <?= $newRole === 'Trainer' ? '' : 'hidden disabled' ?>><?php trainer_fields($prev); ?></fieldset>
            <fieldset data-role-fields="Receptionist" class="flex flex-col gap-4" <?= $newRole === 'Receptionist' ? '' : 'hidden disabled' ?>><?php salary_field($prev); ?></fieldset>
            <button type="submit" class="<?= BTN ?> mt-2"><?= icon('add', 'text-title-lg') ?> Add Staff</button>
        </form>
    </aside>
</div>
<?php app_end();
