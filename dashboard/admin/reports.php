<?php
require_once('../../includes/session_check.php');
require_once('../../includes/db_connect.php');
require_once('../../includes/layout.php');
require_role('Admin');

// 12 months ending with the latest payment (so a quiet month doesn't leave the chart empty).
$last = $conn->query("SELECT MAX(Date_of_purchase) FROM receipt WHERE Voided_on IS NULL")->fetch_row()[0] ?? date('Y-m-d');
$end = new DateTime(date('Y-m-01', strtotime($last)));
$months = [];
for ($i = 11; $i >= 0; $i--) {
    $months[(clone $end)->modify("-$i months")->format('Y-m')] = 0.0;
}
$from = array_key_first($months) . '-01';
$stmt = $conn->prepare("SELECT DATE_FORMAT(Date_of_purchase, '%Y-%m') AS m, SUM(Amount_paid) FROM receipt WHERE Voided_on IS NULL AND Date_of_purchase >= ? GROUP BY m");
$stmt->bind_param("s", $from);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all() as [$m, $sum]) {
    if (isset($months[$m])) $months[$m] = (float) $sum;
}

$byPlan = $conn->query("
    SELECT mp.Name, COUNT(r.Receipt_no) AS Receipts, COALESCE(SUM(r.Amount_paid), 0) AS Revenue
    FROM membership_plan mp LEFT JOIN receipt r ON r.Plan_id = mp.Plan_id AND r.Voided_on IS NULL
    GROUP BY mp.Plan_id, mp.Name ORDER BY Revenue DESC
")->fetch_all(MYSQLI_ASSOC);
$planTotal = array_sum(array_column($byPlan, 'Revenue')) ?: 1;

$thisMonth = date('Y-m');
$stats = $conn->query("
    SELECT
        (SELECT COALESCE(SUM(Amount_paid), 0) FROM receipt WHERE Voided_on IS NULL AND DATE_FORMAT(Date_of_purchase, '%Y-%m') = '$thisMonth') AS month_revenue,
        (SELECT COALESCE(SUM(Amount_paid), 0) FROM receipt WHERE Voided_on IS NULL) AS total_revenue,
        (SELECT COUNT(*) FROM member WHERE DATE_FORMAT(Date_of_joining, '%Y-%m') = '$thisMonth') AS new_members,
        (SELECT COUNT(*) FROM attendance WHERE Check_in >= '" . date('Y-m-d', strtotime('-29 days')) . "') AS visits,
        (SELECT COUNT(*) FROM receipt WHERE Voided_on IS NOT NULL) AS voided
")->fetch_assoc();

// Check-ins per day for the last 14 days.
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i days"))] = 0;
}
$stmt = $conn->prepare("SELECT DATE(Check_in) AS d, COUNT(*) FROM attendance WHERE Check_in >= ? GROUP BY d");
$first = array_key_first($days);
$stmt->bind_param("s", $first);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all() as [$d, $n]) {
    if (isset($days[$d])) $days[$d] = (int) $n;
}

$receipts = $conn->query(RECEIPTS_SQL . " ORDER BY r.Receipt_no DESC")->fetch_all(MYSQLI_ASSOC);

// Simple vertical bar chart; $data is label => value.
function bars(array $data, callable $label, callable $fmt, string $name): string
{
    $max = max($data) ?: 1;
    $out = '<div class="flex items-end gap-1.5 sm:gap-3 h-56" role="img" aria-label="' . e($name) . '">';
    foreach ($data as $k => $v) {
        $h = max(2, round($v / $max * 100));
        $out .= '<div class="flex-1 h-full flex flex-col justify-end items-center gap-1.5 min-w-0" title="' . e($label($k) . ': ' . $fmt($v)) . '">'
            . '<span class="font-label text-label-sm tabular-nums text-on-surface-muted ' . ($v ? '' : 'invisible') . '">' . e($fmt($v)) . '</span>'
            . '<span class="w-full rounded-t-md ' . ($v ? 'bg-iron-red' : 'bg-outline') . '" style="height:' . $h . '%"></span>'
            . '<span class="font-label text-label-sm text-on-surface-muted truncate">' . e($label($k)) . '</span></div>';
    }
    return $out . '</div>';
}
$short = fn($v) => $v >= 1000 ? '৳' . round($v / 1000, 1) . 'k' : '৳' . number_format($v);

app_start('Reports', 'Reports', current_user_name($conn));
page_title('Business', 'Club', 'Reports', pill('Updated ' . date('j M Y, H:i')));
?>
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <?php foreach ([
        ['Revenue this month', 'payments', '৳' . number_format((float) $stats['month_revenue']), date('F Y'), true],
        ['All-time revenue', 'account_balance', '৳' . number_format((float) $stats['total_revenue']), $stats['voided'] . ' voided receipts excluded', false],
        ['New members', 'person_add', $stats['new_members'], 'Joined in ' . date('F'), false],
        ['Visits', 'how_to_reg', $stats['visits'], 'Check-ins in the last 30 days', false],
    ] as [$label, $ic, $value, $sub, $red]): ?>
        <article class="<?= CARD ?> p-6 flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between"><span class="font-label text-label-md uppercase text-on-surface-muted"><?= e($label) ?></span><?= icon($ic, 'text-iron-red text-headline-sm') ?></div>
            <div><p class="font-display text-display-lg tabular-nums <?= $red ? 'text-iron-red' : 'text-on-surface' ?>"><?= e($value) ?></p><p class="font-body text-body-sm text-on-surface-muted pt-1"><?= e($sub) ?></p></div>
        </article>
    <?php endforeach; ?>
</section>

<section class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-6">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Revenue by month</h2>
        <p class="font-body text-body-sm text-on-surface-muted">12 months to <?= e($end->format('F Y')) ?></p>
    </div>
    <?= bars($months, fn($k) => date('M', strtotime("$k-01")), $short, 'Revenue for each of the 12 months to ' . $end->format('F Y')) ?>
</section>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    <section class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Revenue by plan</h2>
        <ul class="flex flex-col gap-4">
            <?php foreach ($byPlan as $p): ?>
                <li class="flex flex-col gap-1.5">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="font-title text-title-md"><?= e($p['Name']) ?> <span class="font-body text-body-sm text-on-surface-muted">· <?= e($p['Receipts']) ?> receipts</span></span>
                        <span class="font-label text-label-lg tabular-nums">৳<?= number_format((float) $p['Revenue']) ?></span>
                    </div>
                    <span class="h-2 rounded-full bg-surface-container-high overflow-hidden"><span class="block h-full bg-iron-red rounded-full" style="width: <?= round($p['Revenue'] / $planTotal * 100) ?>%"></span></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="<?= CARD ?> p-6 sm:p-8 flex flex-col gap-5">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">Check-ins, last 14 days</h2>
        <?= bars($days, fn($k) => date('j', strtotime($k)), fn($v) => (string) $v, 'Check-ins per day over the last 14 days') ?>
    </section>
</div>

<section id="receiptBox" class="<?= CARD ?> overflow-hidden">
    <div class="px-6 py-4 border-b border-outline flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-headline text-headline-sm uppercase text-on-surface">All receipts</h2>
        <label class="relative flex items-center w-full sm:w-72"><?= icon('search', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') ?><span class="sr-only">Search receipts</span>
            <input type="search" data-search-target="#receiptBox" placeholder="Search receipt #, member, plan" class="field pl-11"></label>
    </div>
    <?php receipts_table($receipts, false, '../receptionist/'); ?>
    <p data-no-match hidden class="px-6 py-5 text-on-surface-muted border-t border-outline">No receipt matches that search.</p>
</section>
<?php app_end();
