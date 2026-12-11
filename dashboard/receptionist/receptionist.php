<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

$stmt = $conn->prepare("
    SELECT u.Name, u.Email, u.Age, u.Gender, u.Address, r.Salary
    FROM user u
    JOIN receptionist r ON u.ID = r.Receptionist_ID
    WHERE u.ID = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$receptionist = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$receptionist) {
    exit('Receptionist record not found. Ask an admin to check the receptionist table.');
}
$receipts = $conn->query("
    SELECT r.Receipt_no, u.ID AS Member_ID, u.Name AS Member_Name, mp.Name AS Plan_Name, r.Amount_paid, r.Date_of_purchase
    FROM receipt r
    JOIN user u ON r.Member_id = u.ID
    JOIN membership_plan mp ON r.Plan_id = mp.Plan_id
    ORDER BY r.Receipt_no DESC
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

app_start('Front Desk', 'Dashboard', $receptionist['Name']);
banner('banner-reception', 'Front desk · ' . date('l, j F Y'), 'Welcome back,', $receptionist['Name']);
?>
<section class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <?php foreach ([
        ['register_member.php', 'action-register', 'person_add', 'Register Member', 'Enrol a new member and assign a trainer.'],
        ['manage_members.php', 'action-members', 'groups', 'Manage Members', 'Search the roster, check validity, update profiles.'],
        ['generate_receipts.php', 'action-receipt', 'receipt_long', 'Generate Receipt', 'Record a plan payment and print the receipt.'],
    ] as [$href, $imgKey, $ic, $title, $text]): $src = img($imgKey, '../../'); ?>
        <a href="<?= $href ?>" class="group relative rounded-card overflow-hidden border border-outline min-h-[220px] p-6 flex flex-col justify-between bg-surface-container hover:border-iron-red transition-colors duration-state-change">
            <?php if ($src): ?><img src="<?= e($src) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-60 group-hover:opacity-75 transition-opacity duration-surface-enter"><?php endif; ?>
            <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/70 to-surface/20"></div>
            <div class="relative z-10 flex items-center justify-between">
                <span class="w-12 h-12 rounded-full bg-iron-red flex items-center justify-center"><?= icon($ic, 'text-on-primary text-headline-sm') ?></span>
                <?= icon('arrow_forward', 'text-on-surface text-headline-sm group-hover:translate-x-1 transition-transform duration-state-change') ?>
            </div>
            <div class="relative z-10">
                <h2 class="font-headline text-headline-md uppercase text-on-surface"><?= $title ?></h2>
                <p class="font-body text-body-sm text-on-surface-muted"><?= $text ?></p>
            </div>
        </a>
    <?php endforeach; ?>
</section>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-8 <?= CARD ?> overflow-hidden">
        <div class="px-6 py-4 border-b border-outline flex items-center justify-between">
            <h2 class="font-headline text-headline-sm uppercase text-on-surface">Recent Receipts</h2>
            <a href="generate_receipts.php" class="font-label text-label-md text-iron-red-text hover:underline">New Receipt</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-high border-b border-outline">
                    <tr><th scope="col" class="<?= TH ?>">Receipt #</th><th scope="col" class="<?= TH ?>">Member</th><th scope="col" class="<?= TH ?>">Plan</th><th scope="col" class="<?= TH ?> text-right">Amount</th><th scope="col" class="<?= TH ?>">Date</th></tr>
                </thead>
                <tbody class="divide-y divide-outline">
                    <?php if (!$receipts): ?><tr><td colspan="5" class="<?= TD ?> text-on-surface-muted">No receipts yet.</td></tr><?php endif; ?>
                    <?php foreach ($receipts as $r): ?>
                        <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                            <td class="<?= TD ?> font-label text-iron-red-text tabular-nums">#<?= e($r['Receipt_no']) ?></td>
                            <td class="<?= TD ?>"><span class="flex items-center gap-3"><?= avatar((int) $r['Member_ID'], $r['Member_Name'], 'w-9 h-9') ?><span class="font-title text-title-md"><?= e($r['Member_Name']) ?></span></span></td>
                            <td class="<?= TD ?> text-on-surface-muted"><?= e($r['Plan_Name']) ?></td>
                            <td class="<?= TD ?> text-right font-label tabular-nums">৳<?= number_format((float) $r['Amount_paid']) ?></td>
                            <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= e(date('j M Y', strtotime($r['Date_of_purchase']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="lg:col-span-4 <?= CARD ?> p-6 flex flex-col gap-5">
        <div class="flex items-center gap-4 pb-4 border-b border-outline">
            <?= avatar((int) $_SESSION['user_id'], $receptionist['Name'], 'w-14 h-14') ?>
            <div class="min-w-0">
                <h2 class="font-headline text-headline-sm uppercase text-on-surface">Your Information</h2>
                <p class="font-body text-body-sm text-on-surface-muted truncate"><?= e($receptionist['Email']) ?></p>
            </div>
        </div>
        <dl class="grid grid-cols-2 gap-4">
            <?php foreach (['Age' => $receptionist['Age'], 'Gender' => $receptionist['Gender'], 'Address' => $receptionist['Address'], 'Salary' => '৳' . number_format((float) $receptionist['Salary'])] as $k => $v): ?>
                <div><dt class="font-label text-label-sm uppercase text-on-surface-muted"><?= $k ?></dt><dd class="font-body text-body-md text-on-surface tabular-nums"><?= e($v) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </aside>
</section>
<?php app_end();
