<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Receptionist');

$groups = ['Expiring' => [], 'Expired' => [], 'No payment' => []];
foreach (membership_rows($conn) as $m) {
    $s = membership_status($m['Valid_until']);
    if (isset($groups[$s])) {
        $groups[$s][] = $m;
    }
}
// Soonest to run out first; the most recently lapsed first.
usort($groups['Expiring'], fn($a, $b) => strcmp($a['Valid_until'], $b['Valid_until']));
usort($groups['Expired'], fn($a, $b) => strcmp($b['Valid_until'], $a['Valid_until']));

$titles = [
    'Expiring' => ['Expiring this week', 'Remind them before it runs out.'],
    'Expired' => ['Expired', 'Their last payment has run out.'],
    'No payment' => ['No payment on file', 'Registered but never paid for their plan.'],
];
app_start('Renewals', 'Renewals', current_user_name($conn));
page_title('Front desk', 'Membership', 'Renewals', pill(count($groups['Expiring']) + count($groups['Expired']) . ' to follow up'));
?>
<?php foreach ($groups as $key => $rows): [$title, $hint] = $titles[$key]; ?>
<section class="<?= CARD ?> overflow-hidden">
    <div class="px-6 py-4 border-b border-outline flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($title) ?> <span class="text-iron-red tabular-nums"><?= count($rows) ?></span></h2>
        <p class="font-body text-body-sm text-on-surface-muted"><?= e($hint) ?></p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-high border-b border-outline">
                <tr><th scope="col" class="<?= TH ?>">Member</th><th scope="col" class="<?= TH ?>">Plan</th><th scope="col" class="<?= TH ?>">Valid until</th><th scope="col" class="<?= TH ?>">Last visit</th><th scope="col" class="<?= TH ?> text-right">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-outline">
                <?php if (!$rows): ?><tr><td colspan="5" class="<?= TD ?> text-on-surface-muted">Nobody here.</td></tr><?php endif; ?>
                <?php foreach ($rows as $m): ?>
                    <tr class="hover:bg-surface-container-high transition-colors duration-state-change">
                        <td class="<?= TD ?>"><span class="flex items-center gap-3"><?= avatar((int) $m['ID'], $m['Name'], 'w-10 h-10') ?><span><span class="block font-title text-title-md"><?= e($m['Name']) ?></span><span class="block text-body-sm text-on-surface-muted"><?= e($m['Email']) ?></span></span></span></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($m['Plan_Name'] ?? '—') ?></td>
                        <td class="<?= TD ?> tabular-nums <?= $key === 'Expired' ? 'text-iron-red-text' : '' ?>"><?= $m['Valid_until'] ? e(date('j M Y', strtotime($m['Valid_until']))) : '—' ?></td>
                        <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= $m['Last_visit'] ? e(date('j M Y', strtotime($m['Last_visit']))) : 'Never' ?></td>
                        <td class="<?= TD ?> text-right">
                            <a href="generate_receipts.php?member_id=<?= e($m['ID']) ?>&plan_id=<?= e($m['Plan_id'] ?? '') ?>" class="<?= BTN ?> px-4 py-2"><?= icon('autorenew', 'text-body-lg') ?> Renew</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endforeach; ?>
<?php app_end();
