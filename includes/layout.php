<?php
// Shared page chrome for the IRONHOUSE redesign: <head>, brand mark, the logged-in sidebar shell, status chips.
require_once __DIR__ . '/images.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

function page_head(string $title, string $base, string $bodyClass = ''): void
{ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | IRONHOUSE GYM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/app.css">
    <script src="<?= $base ?>assets/js/script.js" defer></script>
</head>
<body class="bg-surface text-on-surface font-body antialiased <?= e($bodyClass) ?>">
<?php }

function brand(string $size = 'md'): void
{
    $box = $size === 'lg' ? 'w-10 h-10' : 'w-9 h-9'; ?>
    <span class="flex items-center gap-3">
        <span class="<?= $box ?> rounded-md bg-iron-red flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-on-primary text-title-lg" aria-hidden="true">fitness_center</span>
        </span>
        <span class="font-display text-headline-sm uppercase tracking-wider text-on-surface whitespace-nowrap">IRONHOUSE <span class="text-iron-red">GYM</span></span>
    </span>
<?php }

function icon(string $name, string $class = ''): string
{
    return '<span class="material-symbols-outlined ' . $class . '" aria-hidden="true">' . $name . '</span>';
}

const NAV = [
    'Admin' => [
        ['dashboard', 'Dashboard', 'admin.php'],
        ['badge', 'Staff', 'staff.php'],
        ['groups', 'Members', 'members.php'],
        ['bar_chart', 'Reports', 'reports.php'],
        ['fitness_center', 'Equipment', 'manage_equipment.php'],
        ['card_membership', 'Membership Plans', 'manage_membership_plan.php'],
        ['person', 'Profile', 'admin.php#profile'],
    ],
    'Receptionist' => [
        ['dashboard', 'Dashboard', 'receptionist.php'],
        ['how_to_reg', 'Check-in', 'attendance.php'],
        ['person_add', 'Register Member', 'register_member.php'],
        ['groups', 'Manage Members', 'manage_members.php'],
        ['event_repeat', 'Renewals', 'renewals.php'],
        ['receipt_long', 'Generate Receipt', 'generate_receipts.php'],
        ['receipt', 'Receipts', 'receipts.php'],
        ['mail', 'Enquiries', 'enquiries.php'],
        ['person', 'Profile', 'receptionist.php#profile'],
    ],
    'Trainer' => [
        ['dashboard', 'Dashboard', 'trainer.php'],
        ['event', 'Sessions', 'trainer.php#sessions'],
        ['groups', 'My Members', 'trainer.php#members'],
        ['person', 'Profile', 'trainer.php#profile'],
    ],
    'Member' => [
        ['dashboard', 'Dashboard', 'member.php'],
        ['card_membership', 'My Plan', 'member.php#plan'],
        ['event', 'Sessions', 'member.php#sessions'],
        ['monitoring', 'Progress', 'member.php#progress'],
        ['storefront', 'Gym Info', 'member.php#gym'],
        ['person', 'Profile', 'member.php#profile'],
    ],
];

// Opens the logged-in layout: sidebar (role nav + user card) and the <main> column.
// $active is the nav label to highlight. Pages live in dashboard/<role>/, so the site root is ../../
function app_start(string $title, string $active, string $userName): void
{
    $role = $_SESSION['User_type'];
    page_head($title, '../../', 'min-h-screen lg:flex'); ?>
<aside class="lg:w-64 shrink-0 bg-surface-container border-b lg:border-b-0 lg:border-r border-outline lg:min-h-screen flex flex-col justify-between gap-6 p-6 lg:sticky lg:top-0 lg:h-screen">
    <div class="flex flex-col gap-8">
        <a href="../../index.php"><?php brand(); ?></a>
        <nav class="flex flex-wrap lg:flex-col gap-2" aria-label="<?= e($role) ?> navigation">
            <?php foreach (NAV[$role] as [$ic, $label, $href]):
                $on = $label === $active; ?>
                <a href="<?= e($href) ?>" <?= $on ? 'aria-current="page"' : '' ?>
                   class="flex items-center gap-3 rounded-full px-4 py-3 font-label text-label-lg transition-colors duration-state-change <?= $on ? 'bg-iron-red text-on-primary' : 'text-on-surface-muted hover:text-on-surface hover:bg-surface-container-high' ?>">
                    <?= icon($ic, 'text-title-lg ' . ($on ? '' : 'text-iron-red')) ?>
                    <span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <div class="rounded-card bg-surface-container-high border border-outline p-4 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="font-label text-label-lg text-on-surface leading-tight break-words"><?= e($userName) ?></p>
            <p class="font-body text-body-sm text-iron-red-text"><?= e($role === 'Receptionist' ? 'Front Desk' : $role) ?></p>
        </div>
        <a href="../../logout.php" aria-label="Log out" title="Log out"
           class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-surface-container hover:bg-outline text-iron-red border border-outline shrink-0">
            <?= icon('logout', 'text-title-md') ?>
        </a>
    </div>
</aside>
<main class="flex-1 min-w-0 p-5 sm:p-8 flex flex-col gap-8 max-w-[1184px]">
<?php }

function app_end(): void
{ ?>
</main>
</body>
</html>
<?php }

// Photo banner at the top of each dashboard.
function banner(string $imgKey, string $eyebrow, string $before, string $red = ''): void
{
    $src = img($imgKey, '../../'); ?>
    <section class="relative rounded-card overflow-hidden border border-outline p-8 flex flex-col justify-end min-h-[180px] bg-surface-container">
        <?php if ($src): ?><img src="<?= e($src) ?>" alt="" class="absolute inset-0 w-full h-full object-cover"><?php endif; ?>
        <div class="absolute inset-0 bg-gradient-to-r from-surface via-surface/85 to-surface/40"></div>
        <div class="absolute top-0 right-0 w-28 h-3 stripe-accent opacity-90" aria-hidden="true"></div>
        <div class="relative z-10 flex flex-col gap-1">
            <p class="font-label text-label-md uppercase tracking-widest text-on-surface-muted tabular-nums"><?= e($eyebrow) ?></p>
            <h1 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface"><?= e($before) ?> <span class="text-iron-red"><?= e($red) ?></span></h1>
        </div>
    </section>
<?php }

// Coloured pill for equipment condition and membership status.
function chip(string $label): string
{
    $tone = [
        'Excellent' => 'bg-success-container text-on-success-container',
        'Good' => 'bg-success-container text-on-success-container',
        'Active' => 'bg-success-container text-on-success-container',
        'New' => 'bg-info-container text-on-info-container',
        'Fair' => 'bg-warning-container text-on-warning-container',
        'Expired' => 'bg-iron-red-tint text-iron-red-text',
        'Void' => 'bg-iron-red-tint text-iron-red-text',
        'Cancelled' => 'bg-iron-red-tint text-iron-red-text',
        'Expiring' => 'bg-warning-container text-on-warning-container',
        'Contacted' => 'bg-warning-container text-on-warning-container',
        'Booked' => 'bg-info-container text-on-info-container',
        'Done' => 'bg-success-container text-on-success-container',
        'Joined' => 'bg-success-container text-on-success-container',
        'Poor' => 'bg-iron-red-tint text-iron-red-text',
    ][$label] ?? 'bg-surface-container-high text-on-surface-muted';
    return '<span class="inline-flex rounded-full px-3 py-1 font-label text-label-md ' . $tone . '">' . e($label) . '</span>';
}

// Photo if there is one, else initials on a dark disc.
function avatar(int $userId, string $name, string $size = 'w-11 h-11'): string
{
    $src = img("user-$userId", '../../');
    if ($src) {
        return '<img src="' . e($src) . '" alt="" class="' . $size . ' rounded-full object-cover border border-outline shrink-0">';
    }
    $initials = strtoupper(implode('', array_map(fn($w) => $w[0] ?? '', array_slice(preg_split('/\s+/', trim($name)), 0, 2))));
    return '<span class="' . $size . ' rounded-full bg-surface-container-high border border-outline shrink-0 inline-flex items-center justify-center font-label text-label-lg text-on-surface">' . e($initials) . '</span>';
}

function alerts(string $success = '', string $error = ''): void
{
    if ($success) echo '<div role="status" class="rounded-card border border-success/40 bg-success-container text-on-success-container px-5 py-3 font-body text-body-md">' . e($success) . '</div>';
    if ($error) echo '<div role="alert" class="rounded-card border border-iron-red/40 bg-iron-red-tint text-iron-red-text px-5 py-3 font-body text-body-md">' . e($error) . '</div>';
}

// Name of the logged-in user, for the sidebar card.
function current_user_name(mysqli $conn): string
{
    $stmt = $conn->prepare("SELECT Name FROM user WHERE ID = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    return (string) ($stmt->get_result()->fetch_row()[0] ?? '');
}

// Plain page title for the inner (non-dashboard) pages, with an optional element on the right.
function page_title(string $eyebrow, string $before, string $red, string $right = ''): void
{ ?>
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text mb-1"><?= e($eyebrow) ?></p>
            <h1 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface"><?= e($before) ?> <span class="text-iron-red"><?= e($red) ?></span></h1>
        </div>
        <?= $right ?>
    </header>
<?php }

function pill(string $text): string
{
    return '<span class="inline-flex items-center gap-2 rounded-full bg-surface-container border border-outline px-4 py-2 font-label text-label-md text-on-surface tabular-nums">' . e($text) . '</span>';
}

// Button styles used everywhere.
const BTN = 'inline-flex items-center justify-center gap-2 rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-6 py-3 font-label text-label-lg transition-colors duration-state-change';
const BTN_GHOST = 'inline-flex items-center justify-center gap-1.5 rounded-full bg-surface-container-high hover:bg-outline text-on-surface border border-outline-strong px-4 py-2 font-label text-label-md transition-colors duration-state-change';
const CARD = 'rounded-card bg-surface-container border border-outline';
const TH = 'px-6 py-3 text-on-surface-muted uppercase font-label text-label-md';
const TD = 'px-6 py-4 text-body-md';

// Inline SVG line chart of weight over time. $rows: newest first, with Weight and Date_of_measurement.
function weight_chart(array $rows): string
{
    $pts = array_reverse(array_values(array_filter($rows, fn($r) => $r['Weight'] > 0)));
    if (count($pts) < 2) {
        return '<p class="font-body text-body-md text-on-surface-muted py-10 text-center">The chart appears after two measurements.</p>';
    }
    $w = 640; $h = 220; $pad = 28;
    $ws = array_map(fn($r) => (float) $r['Weight'], $pts);
    $min = min($ws) - 1; $max = max($ws) + 1;
    $n = count($pts) - 1;
    $xy = [];
    foreach ($ws as $i => $v) {
        $xy[] = [$pad + $i * ($w - 2 * $pad) / $n, $h - $pad - ($v - $min) / ($max - $min) * ($h - 2 * $pad)];
    }
    $line = implode(' ', array_map(fn($p) => round($p[0], 1) . ',' . round($p[1], 1), $xy));
    $area = $line . ' ' . round(end($xy)[0], 1) . ',' . ($h - $pad) . ' ' . $pad . ',' . ($h - $pad);
    $label = 'Weight from ' . $ws[0] . ' kg to ' . end($ws) . ' kg over ' . count($pts) . ' measurements';
    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="w-full h-auto" role="img" aria-label="' . e($label) . '">'
        . '<defs><linearGradient id="wArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E5241B" stop-opacity=".35"/><stop offset="1" stop-color="#E5241B" stop-opacity="0"/></linearGradient></defs>'
        . '<line x1="' . $pad . '" y1="' . ($h - $pad) . '" x2="' . ($w - $pad) . '" y2="' . ($h - $pad) . '" stroke="#26262A"/>'
        . '<polygon points="' . $area . '" fill="url(#wArea)"/>'
        . '<polyline points="' . $line . '" fill="none" stroke="#E5241B" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>';
    foreach ($xy as $i => [$x, $y]) {
        $svg .= '<circle cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="4.5" fill="#0B0B0C" stroke="#E5241B" stroke-width="2.5"/>'
            . '<text x="' . round($x, 1) . '" y="' . round($y - 12, 1) . '" fill="#F2F2F3" font-size="12" text-anchor="middle" font-family="Barlow">' . e($ws[$i]) . '</text>'
            . '<text x="' . round($x, 1) . '" y="' . ($h - 8) . '" fill="#A1A1AA" font-size="11" text-anchor="middle" font-family="Barlow">' . e(date('j M', strtotime($pts[$i]['Date_of_measurement']))) . '</text>';
    }
    return $svg . '</svg>';
}

function bmi($height, $weight): ?float
{
    return $height > 0 && $weight > 0 ? round($weight / (($height / 100) ** 2), 1) : null;
}

// Every member with their current plan, when it runs out (latest non-void payment + duration) and last visit.
function membership_rows(mysqli $conn): array
{
    return $conn->query("
        SELECT u.ID, u.Name, u.Email, mp.Plan_id, mp.Name AS Plan_Name, mp.Amount,
               (SELECT DATE_ADD(MAX(r.Date_of_purchase), INTERVAL mp.Duration DAY) FROM receipt r
                WHERE r.Member_id = u.ID AND r.Plan_id = mp.Plan_id AND r.Voided_on IS NULL) AS Valid_until,
               (SELECT MAX(a.Check_in) FROM attendance a WHERE a.Member_ID = u.ID) AS Last_visit
        FROM user u
        JOIN member m ON m.Member_ID = u.ID
        LEFT JOIN uses us ON us.Member_ID = u.ID
        LEFT JOIN membership_plan mp ON mp.Plan_id = us.Plan_ID
        ORDER BY u.Name
    ")->fetch_all(MYSQLI_ASSOC);
}

// 'Active', 'Expiring' (within 7 days), 'Expired' or 'No payment'.
function membership_status(?string $validUntil): string
{
    if (!$validUntil) return 'No payment';
    if ($validUntil < date('Y-m-d')) return 'Expired';
    return $validUntil <= date('Y-m-d', strtotime('+7 days')) ? 'Expiring' : 'Active';
}

// Receipts table used by the front desk and admin. $canVoid adds a Void button to live receipts.
function receipts_table(array $rows, bool $canVoid = false, string $viewBase = ''): void
{ ?>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-high border-b border-outline">
                <tr><th scope="col" class="<?= TH ?>">Receipt #</th><th scope="col" class="<?= TH ?>">Member</th><th scope="col" class="<?= TH ?>">Plan</th><th scope="col" class="<?= TH ?> text-right">Amount</th><th scope="col" class="<?= TH ?>">Paid on</th><th scope="col" class="<?= TH ?>">Issued by</th><th scope="col" class="<?= TH ?> text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-outline">
                <?php if (!$rows): ?><tr><td colspan="7" class="<?= TD ?> text-on-surface-muted">No receipts found.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): $void = $r['Voided_on'] !== null; ?>
                    <tr class="search-row hover:bg-surface-container-high transition-colors duration-state-change <?= $void ? 'opacity-60' : '' ?>" data-search="<?= e(strtolower($r['Receipt_no'] . ' ' . $r['Member_Name'] . ' ' . $r['Plan_Name'])) ?>">
                        <td class="<?= TD ?> font-label text-iron-red-text tabular-nums">#<?= e($r['Receipt_no']) ?></td>
                        <td class="<?= TD ?>"><span class="flex items-center gap-3"><?= avatar((int) $r['Member_ID'], $r['Member_Name'], 'w-9 h-9') ?><span class="font-title text-title-md"><?= e($r['Member_Name']) ?></span></span></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($r['Plan_Name']) ?></td>
                        <td class="<?= TD ?> text-right font-label tabular-nums <?= $void ? 'line-through' : '' ?>">৳<?= number_format((float) $r['Amount_paid']) ?></td>
                        <td class="<?= TD ?> text-on-surface-muted tabular-nums"><?= e(date('j M Y', strtotime($r['Date_of_purchase']))) ?></td>
                        <td class="<?= TD ?> text-on-surface-muted"><?= e($r['Issued_By'] ?? '—') ?></td>
                        <td class="<?= TD ?>"><div class="flex justify-end items-center gap-2">
                            <?php if ($void): ?><?= chip('Void') ?><?php endif; ?>
                            <a href="<?= $viewBase ?>receipt.php?no=<?= e($r['Receipt_no']) ?>" class="<?= BTN_GHOST ?>"><?= icon('visibility', 'text-body-lg') ?> View</a>
                            <?php if ($canVoid && !$void): ?>
                                <form method="POST" onsubmit="return confirm('Void receipt #<?= e($r['Receipt_no']) ?>? It will stop counting towards revenue and membership validity.')">
                                    <input type="hidden" name="void_id" value="<?= e($r['Receipt_no']) ?>">
                                    <button type="submit" class="<?= BTN_GHOST ?> text-iron-red-text"><?= icon('block', 'text-body-lg') ?> Void</button>
                                </form>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php }

const RECEIPTS_SQL = "
    SELECT r.Receipt_no, r.Member_id AS Member_ID, u.Name AS Member_Name, mp.Name AS Plan_Name, r.Amount_paid,
           r.Date_of_purchase, r.Date_of_creation, r.Voided_on, g.Name AS Issued_By
    FROM receipt r
    JOIN user u ON r.Member_id = u.ID
    JOIN membership_plan mp ON r.Plan_id = mp.Plan_id
    LEFT JOIN user g ON r.Generated_by = g.ID";


// Attributes for a .fill-row list of $n items. $max: most columns on [phone, sm, lg, xl].
// Each breakpoint is balanced (5 items, max 4 -> 3 + 2) and the last row stretches, so no row has a gap.
function fill_row(int $n, array $max = [1, 2, 3, 4], string $gap = '1.5rem', string $class = ''): string
{
    $style = '--gap:' . $gap;
    foreach ($max as $i => $m) {
        $rows = max(1, (int) ceil($n / $m));
        $style .= ";--c$i:" . max(1, (int) ceil($n / $rows));
    }
    return 'class="fill-row ' . $class . '" style="' . $style . '"';
}

// A big stat number that scales down to fit its @container card.
function fit_num(string $text, string $class = '', string $max = '52px'): string
{
    return '<div class="@container w-full"><p class="fit-num font-display font-extrabold leading-[1.05] tracking-[-0.5px] tabular-nums ' . $class . '" style="--len:' . max(3, mb_strlen($text)) . ';--fs:' . $max . '">' . e($text) . '</p></div>';
}
