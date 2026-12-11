<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Admin');

$members = membership_rows($conn);
$trainers = $conn->query("SELECT tr.Member_ID, u.Name FROM trains tr JOIN user u ON u.ID = tr.Trainer_ID")->fetch_all(MYSQLI_ASSOC);
$trainerOf = array_column($trainers, 'Name', 'Member_ID');
$counts = array_count_values(array_map(fn($m) => membership_status($m['Valid_until']), $members));

app_start('Members', 'Members', current_user_name($conn));
page_title('Club roster', 'All', 'Members', '<label class="relative flex items-center w-full sm:w-80">' . icon('search', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') . '<span class="sr-only">Search members</span><input type="search" data-search-target="#memberBox" placeholder="Search name, email, plan, trainer" class="field pl-11"></label>');
?>
<section class="flex flex-wrap gap-3">
    <?php foreach (['Active', 'Expiring', 'Expired', 'No payment'] as $s): ?><?= pill(($counts[$s] ?? 0) . ' ' . strtolower($s)) ?><?php endforeach; ?>
</section>
<section id="memberBox" class="<?= CARD ?> overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-high border-b border-outline">
                <tr><th scope="col" class="<?= TH ?>">Member</th><th scope="col" class="<?= TH ?>">Plan</th><th scope="col" class="<?= TH ?>">Trainer</th><th scope="col" class="<?= TH ?>">Valid until</th><th scope="col" class="<?= TH ?>">Last visit</th></tr>
            </thead>
            <tbody class="divide-y divide-outline">
                <?php foreach ($members as $m): $s = membership_status($m['Valid_until']); $t = $trainerOf[$m['ID']] ?? ''; ?>
                    <tr class="search-row hover:bg-surface-container-high transition-colors duration-state-change" data-search="<?= e(strtolower($m['Name'] . ' ' . $m['Email'] . ' ' . $m['Plan_Name'] . ' ' . $t)) ?>">
                        <td class="<?= TD ?>"><span class="flex items-center gap-3"><?= avatar((int) $m['ID'], $m['Name']) ?><span><span class="block font-title text-title-md"><?= e($m['Name']) ?></span><span class="block text-body-sm text-on-surface-muted"><?= e($m['Email']) ?></span></span></span></td>
                        <td class="<?= TD ?>"><?= e($m['Plan_Name'] ?? '—') ?></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($t ?: '—') ?></td>
                        <td class="<?= TD ?>"><span class="flex items-center gap-2 tabular-nums"><?= $m['Valid_until'] ? e(date('j M Y', strtotime($m['Valid_until']))) : '' ?> <?= chip($s) ?></span></td>
                        <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= $m['Last_visit'] ? e(date('j M Y', strtotime($m['Last_visit']))) : 'Never' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p data-no-match hidden class="px-6 py-5 text-on-surface-muted border-t border-outline">No member matches that search.</p>
</section>
<p class="font-body text-body-sm text-on-surface-muted">The front desk registers, edits and renews members. This view is read-only.</p>
<?php app_end();
