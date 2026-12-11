<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_id'])) {
        $id = (int) $_POST['update_id'];
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $age = (int) ($_POST['age'] ?? 0);
        $gender = $_POST['gender'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $trainer_id = (int) ($_POST['trainer_id'] ?? 0);
        $plan_id = (int) ($_POST['plan_id'] ?? 0);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($gender, ['Male', 'Female', 'Other'], true)) {
            $_SESSION['error_message'] = 'Name, a valid email and gender are required.';
        } else {
            $conn->begin_transaction();
            try {
                // User_type check keeps this page from editing staff accounts.
                $stmt = $conn->prepare("UPDATE user SET Name=?, Email=?, Age=?, Gender=?, Address=? WHERE ID=? AND User_type='Member'");
                $stmt->bind_param("ssissi", $name, $email, $age, $gender, $address, $id);
                $stmt->execute();

                $stmt = $conn->prepare("DELETE FROM trains WHERE Member_ID = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                if ($trainer_id > 0) {
                    $stmt = $conn->prepare("INSERT INTO trains (Member_ID, Trainer_ID) VALUES (?, ?)");
                    $stmt->bind_param("ii", $id, $trainer_id);
                    $stmt->execute();
                }
                // Switching plan: validity then follows payments for the new plan.
                if ($plan_id > 0) {
                    $stmt = $conn->prepare("DELETE FROM uses WHERE Member_ID = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt = $conn->prepare("INSERT INTO uses (Plan_ID, Member_ID) VALUES (?, ?)");
                    $stmt->bind_param("ii", $plan_id, $id);
                    $stmt->execute();
                }
                $conn->commit();
                $_SESSION['success_message'] = 'Member updated.';
            } catch (mysqli_sql_exception $ex) {
                $conn->rollback();
                $_SESSION['error_message'] = $ex->getCode() === 1062 ? 'That email is already used by another account.' : 'Could not update member: ' . $ex->getMessage();
            }
        }
    }

    if (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        $conn->begin_transaction();
        try {
            foreach (['trains', 'uses', 'body_measurement', 'attendance', 'training_session', 'trainer_note'] as $table) {
                $stmt = $conn->prepare("DELETE FROM $table WHERE Member_ID = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
            }
            $stmt = $conn->prepare("DELETE FROM member WHERE Member_ID = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt = $conn->prepare("DELETE FROM user WHERE ID = ? AND User_type = 'Member'");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $conn->commit();
            $_SESSION['success_message'] = 'Member deleted.';
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            // Receipts are payment records; the foreign key protects them on purpose.
            $_SESSION['error_message'] = $ex->getCode() === 1451
                ? 'This member has payment receipts, so they can\'t be deleted.'
                : 'Could not delete member: ' . $ex->getMessage();
        }
    }

    header("Location: manage_members.php");
    exit();
}

$members = $conn->query("
    SELECT u.ID, u.Name, u.Email, u.Age, u.Gender, u.Address, m.Date_of_joining,
           (SELECT Trainer_ID FROM trains t WHERE t.Member_ID = u.ID LIMIT 1) AS Trainer_ID,
           mp.Name AS Plan_Name, us.Plan_ID AS Plan_id,
           (SELECT DATE_ADD(MAX(r.Date_of_purchase), INTERVAL mp.Duration DAY)
            FROM receipt r WHERE r.Member_id = u.ID AND r.Plan_id = us.Plan_ID AND r.Voided_on IS NULL) AS Valid_until
    FROM user u
    JOIN member m ON u.ID = m.Member_ID
    LEFT JOIN uses us ON us.Member_ID = u.ID
    LEFT JOIN membership_plan mp ON mp.Plan_id = us.Plan_ID
    WHERE u.User_type = 'Member'
    ORDER BY u.Name
");
$trainers = $conn->query("SELECT t.Trainer_ID, u.Name FROM trainer t JOIN user u ON u.ID = t.Trainer_ID ORDER BY u.Name")->fetch_all(MYSQLI_ASSOC);
$plans = $conn->query("SELECT Plan_id, Name FROM membership_plan ORDER BY Duration")->fetch_all(MYSQLI_ASSOC);

$success = $_SESSION['success_message'] ?? '';
$error = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
app_start('Manage Members', 'Manage Members', current_user_name($conn));
page_title('Member roster', 'Manage', 'Members', '<label class="relative flex items-center w-full sm:w-80">' . icon('search', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') . '<span class="sr-only">Search members</span><input type="search" id="memberSearch" placeholder="Search name, email, trainer" class="field pl-11"></label>');
alerts($success, $error);
$trainerNames = array_column($trainers, 'Name', 'Trainer_ID');
?>
<section class="<?= CARD ?> overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-high border-b border-outline">
                <tr>
                    <th scope="col" class="<?= TH ?>">Member</th><th scope="col" class="<?= TH ?>">Age</th><th scope="col" class="<?= TH ?>">Plan</th>
                    <th scope="col" class="<?= TH ?>">Trainer</th><th scope="col" class="<?= TH ?>">Valid until</th><th scope="col" class="<?= TH ?> text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline" id="memberRows">
                <?php if ($members->num_rows === 0): ?><tr><td colspan="6" class="<?= TD ?> text-on-surface-muted">No members yet.</td></tr><?php endif; ?>
                <?php while ($row = $members->fetch_assoc()):
                    $id = (int) $row['ID'];
                    $status = membership_status($row['Valid_until']);
                    $trainerName = $trainerNames[$row['Trainer_ID']] ?? ''; ?>
                    <tr class="member-row hover:bg-surface-container-high transition-colors duration-state-change" data-search="<?= e(strtolower($row['Name'] . ' ' . $row['Email'] . ' ' . $trainerName)) ?>">
                        <td class="<?= TD ?>">
                            <span class="flex items-center gap-3">
                                <?= avatar($id, $row['Name']) ?>
                                <span class="min-w-0"><span class="block font-title text-title-md text-on-surface"><?= e($row['Name']) ?></span><span class="block text-body-sm text-on-surface-muted"><?= e($row['Email']) ?></span></span>
                            </span>
                        </td>
                        <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= e($row['Age']) ?> · <?= e($row['Gender']) ?></td>
                        <td class="<?= TD ?> text-on-surface"><?= e($row['Plan_Name'] ?? '—') ?></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($trainerName ?: '—') ?></td>
                        <td class="<?= TD ?>">
                            <?php if (!$row['Valid_until']): ?><span class="text-on-surface-muted">No payment</span>
                            <?php else: ?><span class="flex items-center gap-2 tabular-nums"><?= e(date('j M Y', strtotime($row['Valid_until']))) ?> <?= chip($status) ?></span><?php endif; ?>
                        </td>
                        <td class="<?= TD ?>">
                            <span class="flex justify-end gap-2">
                                <button type="button" data-toggle="edit_<?= $id ?>" aria-expanded="false" class="<?= BTN_GHOST ?>"><?= icon('edit', 'text-iron-red text-body-lg') ?> Edit</button>
                                <form method="POST" onsubmit="return confirmDelete('member')">
                                    <input type="hidden" name="delete_id" value="<?= $id ?>">
                                    <button type="submit" aria-label="Delete <?= e($row['Name']) ?>" class="<?= BTN_GHOST ?> px-3"><?= icon('delete', 'text-iron-red text-body-lg') ?></button>
                                </form>
                            </span>
                        </td>
                    </tr>
                    <tr id="edit_<?= $id ?>" hidden class="bg-surface-container-high">
                        <td colspan="6" class="px-6 py-5">
                            <form method="POST" onsubmit="return confirmUpdate('member')" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                                <input type="hidden" name="update_id" value="<?= $id ?>">
                                <label class="flex flex-col gap-1.5 lg:col-span-2"><span class="font-label text-label-md">Name</span><input type="text" name="name" class="field" value="<?= e($row['Name']) ?>" required></label>
                                <label class="flex flex-col gap-1.5 lg:col-span-2"><span class="font-label text-label-md">Email</span><input type="email" name="email" class="field" value="<?= e($row['Email']) ?>" required></label>
                                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Age</span><input type="number" name="age" min="0" max="120" class="field" value="<?= e($row['Age']) ?>"></label>
                                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Gender</span>
                                    <select name="gender" class="field"><?php foreach (['Male', 'Female', 'Other'] as $g): ?><option value="<?= $g ?>" <?= $row['Gender'] === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></label>
                                <label class="flex flex-col gap-1.5 lg:col-span-2"><span class="font-label text-label-md">Address</span><input type="text" name="address" class="field" value="<?= e($row['Address']) ?>"></label>
                                <label class="flex flex-col gap-1.5 lg:col-span-2"><span class="font-label text-label-md">Plan <span class="text-on-surface-muted">(no receipt needed)</span></span>
                                    <select name="plan_id" class="field"><?php if (!$row['Plan_id']): ?><option value="0">No plan</option><?php endif; ?><?php foreach ($plans as $p): ?><option value="<?= e($p['Plan_id']) ?>" <?= (int) $row['Plan_id'] === (int) $p['Plan_id'] ? 'selected' : '' ?>><?= e($p['Name']) ?></option><?php endforeach; ?></select></label>
                                <label class="flex flex-col gap-1.5"><span class="font-label text-label-md">Trainer</span>
                                    <select name="trainer_id" class="field"><option value="0">None</option><?php foreach ($trainers as $t): ?><option value="<?= e($t['Trainer_ID']) ?>" <?= (int) $row['Trainer_ID'] === (int) $t['Trainer_ID'] ? 'selected' : '' ?>><?= e($t['Name']) ?></option><?php endforeach; ?></select></label>
                                <button type="submit" class="<?= BTN ?>"><?= icon('save', 'text-title-lg') ?> Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <p id="noMatch" hidden class="px-6 py-5 text-on-surface-muted border-t border-outline">No member matches that search.</p>
</section>
<?php app_end();
