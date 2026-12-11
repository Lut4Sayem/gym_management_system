<?php
// Public home page. Plans, trainers and equipment come straight from the database.
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
require_once('includes/db_connect.php');
require_once('includes/layout.php');

// Website enquiry: goes to the front desk's Enquiries page.
$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enquiry'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $plan_id = (int) ($_POST['plan_id'] ?? 0) ?: null;
    $message = trim($_POST['message'] ?? '');
    if (($_POST['website'] ?? '') !== '') {
        header('Location: index.php?sent=1#join'); // honeypot filled in: a bot, drop it quietly
        exit();
    }
    if ($name === '' || !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $formError = 'Please enter your name and a phone number.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'That email doesn\'t look right.';
    } elseif (strlen($message) > 1000) {
        $formError = 'Please keep the message under 1000 characters.';
    } else {
        $now = date('Y-m-d H:i:s');
        $emailOrNull = $email ?: null;
        $stmt = $conn->prepare("INSERT INTO enquiry (Name, Phone, Email, Plan_id, Message, Created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiss", $name, $phone, $emailOrNull, $plan_id, $message, $now);
        $stmt->execute();
        header('Location: index.php?sent=1#join');
        exit();
    }
}
$pickedPlan = (int) ($_POST['plan_id'] ?? $_GET['plan'] ?? 0);

$plans = $conn->query("SELECT Plan_id, Name, Duration, Amount FROM membership_plan ORDER BY Duration")->fetch_all(MYSQLI_ASSOC);
$trainers = $conn->query("
    SELECT u.ID, u.Name, t.Shift_start, t.Shift_end
    FROM trainer t JOIN user u ON u.ID = t.Trainer_ID
    ORDER BY t.Shift_start, u.Name
")->fetch_all(MYSQLI_ASSOC);
$equipment = $conn->query("SELECT Name, Quantity FROM gym_equipment ORDER BY Equipment_ID")->fetch_all(MYSQLI_ASSOC);
$totalItems = array_sum(array_column($equipment, 'Quantity'));

// The second-longest plan is shown as the highlighted "best value" card.
$bestIndex = count($plans) > 2 ? count($plans) - 2 : -1;
$loggedIn = isset($_SESSION['user_id']);

page_head('Strength Club in Dhaka', '', 'min-h-screen flex flex-col');
?>
<header class="sticky top-0 z-30 bg-surface/95 backdrop-blur border-b border-outline">
    <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-4 flex items-center justify-between gap-6">
        <a href="#top"><?php brand('lg'); ?></a>
        <nav class="hidden md:flex items-center gap-8" aria-label="Main navigation">
            <a href="#top" class="font-label text-label-lg text-iron-red-text">Home</a>
            <a href="#plans" class="font-label text-label-lg text-on-surface-muted hover:text-on-surface transition-colors duration-state-change">Plans</a>
            <a href="#trainers" class="font-label text-label-lg text-on-surface-muted hover:text-on-surface transition-colors duration-state-change">Trainers</a>
            <a href="#equipment" class="font-label text-label-lg text-on-surface-muted hover:text-on-surface transition-colors duration-state-change">Equipment</a>
            <a href="#contact" class="font-label text-label-lg text-on-surface-muted hover:text-on-surface transition-colors duration-state-change">Contact</a>
        </nav>
        <a href="<?= $loggedIn ? 'dashboard_redirect.php' : 'login.php' ?>" class="inline-flex items-center justify-center rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-6 py-2.5 font-label text-label-lg transition-colors duration-state-change">
            <?= $loggedIn ? 'My Dashboard' : 'Member Login' ?>
        </a>
    </div>
</header>

<main id="top" class="flex-1">
    <section class="relative overflow-hidden border-b border-outline">
        <img src="<?= e(img('hero')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-r from-surface via-surface/85 to-surface/35"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-surface via-transparent to-surface/40"></div>
        <div class="absolute top-0 left-0 w-24 h-4 stripe-accent opacity-90" aria-hidden="true"></div>
        <div class="absolute bottom-0 right-0 w-36 h-4 stripe-accent opacity-90" aria-hidden="true"></div>
        <div class="relative z-10 max-w-[1360px] mx-auto px-5 sm:px-8 py-20 sm:py-28 flex flex-col items-start gap-6">
            <p class="font-display text-headline-sm uppercase tracking-widest text-on-surface-muted">Be stronger than</p>
            <h1 class="font-display text-[56px] leading-[56px] sm:text-display-xl uppercase tracking-tight text-on-surface max-w-2xl">
                Your <span class="block text-iron-red">Excuses</span>
            </h1>
            <p class="font-body text-body-lg text-on-surface-muted max-w-xl text-pretty">
                Dhaka's high-performance strength floor with certified coaches, <?= e($totalItems) ?>+ pieces of kit, and training shifts from 08:00 to 20:00.
            </p>
            <div class="flex flex-wrap items-center gap-4 pt-2">
                <a href="#join" class="inline-flex items-center justify-center rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-8 py-3.5 font-label text-label-lg transition-colors duration-state-change">Join Now</a>
                <a href="#plans" class="inline-flex items-center justify-center rounded-full bg-surface-container-high hover:bg-outline text-on-surface border border-outline-strong px-8 py-3.5 font-label text-label-lg transition-colors duration-state-change">See Plans</a>
            </div>
        </div>
    </section>

    <section class="bg-surface-white text-on-surface-white border-b border-outline">
        <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php foreach ([
                ['fitness_center', 'Modern Equipment', "$totalItems commercial strength and cardio stations, maintained daily."],
                ['sports_martial_arts', 'Expert Trainers', count($trainers) . ' dedicated coaches for strength, boxing and conditioning.'],
                ['schedule', 'Flexible Shifts', 'Coached training blocks from 08:00 to 20:00 every day.'],
                ['monitoring', 'Progress Tracking', 'Height, weight and BMI logs inside your member portal.'],
            ] as [$ic, $title, $text]): ?>
                <div class="flex items-start gap-4">
                    <span class="w-12 h-12 rounded-md border border-black/10 flex items-center justify-center shrink-0"><?= icon($ic, 'text-iron-red text-headline-md') ?></span>
                    <div>
                        <h2 class="font-headline text-headline-sm uppercase text-on-surface-white"><?= e($title) ?></h2>
                        <p class="font-body text-body-sm text-[#52525B]"><?= e($text) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="plans" class="max-w-[1360px] mx-auto px-5 sm:px-8 py-16 scroll-mt-20">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div>
                <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text mb-2">Transparent pricing</p>
                <h2 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface">Membership <span class="text-iron-red">Plans</span></h2>
            </div>
            <p class="font-body text-body-md text-on-surface-muted max-w-md">Full access to the strength floor, cardio zone and locker rooms across every shift. Sign up at the front desk.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
            <?php foreach ($plans as $i => $p):
                $best = $i === $bestIndex; ?>
                <article class="rounded-card bg-surface-container <?= $best ? 'border-2 border-iron-red' : 'border border-outline' ?> p-6 flex flex-col justify-between gap-6">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($p['Name']) ?></h3>
                            <?php if ($best): ?><span class="rounded-full bg-iron-red text-on-primary px-3 py-1 font-label text-label-md">Best value</span><?php endif; ?>
                        </div>
                        <p class="font-body text-body-sm text-on-surface-muted tabular-nums"><?= e($p['Duration']) ?> days full access</p>
                        <p class="font-display text-display-lg tabular-nums <?= $best ? 'text-iron-red' : 'text-on-surface' ?>">৳<?= number_format((float) $p['Amount']) ?></p>
                        <ul class="flex flex-col gap-2 pt-3 border-t border-outline text-body-sm text-on-surface-muted">
                            <li class="flex items-center gap-2"><?= icon('check_circle', 'text-iron-red text-body-lg') ?> Unlimited floor access</li>
                            <li class="flex items-center gap-2"><?= icon('check_circle', 'text-iron-red text-body-lg') ?> Assigned personal trainer</li>
                            <li class="flex items-center gap-2"><?= icon('check_circle', 'text-iron-red text-body-lg') ?> Progress tracking</li>
                        </ul>
                    </div>
                    <a href="?plan=<?= e($p['Plan_id']) ?>#join" class="w-full inline-flex items-center justify-center rounded-full px-5 py-3 font-label text-label-lg transition-colors duration-state-change <?= $best ? 'bg-iron-red hover:bg-iron-red-hover text-on-primary' : 'bg-surface-container-high hover:bg-outline text-on-surface border border-outline-strong' ?>">Choose <?= e($p['Name']) ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="trainers" class="max-w-[1360px] mx-auto px-5 sm:px-8 py-16 border-t border-outline scroll-mt-20">
        <div class="mb-10">
            <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text mb-2">Coaching roster</p>
            <h2 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface">Meet the <span class="text-iron-red">Trainers</span></h2>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 sm:gap-6">
            <?php foreach ($trainers as $t): $src = img('user-' . $t['ID']); ?>
                <article class="rounded-card bg-surface-container border border-outline overflow-hidden flex flex-col">
                    <div class="relative aspect-[3/4] overflow-hidden bg-surface-container-high flex items-center justify-center">
                        <?php if ($src): ?>
                            <img src="<?= e($src) ?>" alt="<?= e($t['Name']) ?>" loading="lazy" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-surface-container via-transparent to-transparent"></div>
                        <?php else: ?>
                            <?= icon('person', 'text-outline-strong text-[64px]') ?>
                        <?php endif; ?>
                    </div>
                    <div class="p-5 flex flex-col gap-1">
                        <h3 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($t['Name']) ?></h3>
                        <p class="font-body text-body-sm text-iron-red-text tabular-nums"><?= e(substr($t['Shift_start'], 0, 5)) ?> to <?= e(substr($t['Shift_end'], 0, 5)) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="equipment" class="max-w-[1360px] mx-auto px-5 sm:px-8 py-16 border-t border-outline scroll-mt-20">
        <div class="mb-10">
            <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text mb-2">Training floor</p>
            <h2 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface">Our <span class="text-iron-red">Equipment</span></h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
            <?php foreach ($equipment as $q): $src = img(equipment_img_key($q['Name'])); ?>
                <article class="rounded-card bg-surface-container-high border border-outline overflow-hidden relative aspect-[4/3]">
                    <?php if ($src): ?><img src="<?= e($src) ?>" alt="" loading="lazy" class="w-full h-full object-cover"><?php endif; ?>
                    <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/35 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 flex items-end justify-between gap-2">
                        <h3 class="font-headline text-headline-sm uppercase text-on-surface"><?= e($q['Name']) ?></h3>
                        <span class="font-label text-label-md text-on-surface-muted tabular-nums">×<?= e($q['Quantity']) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="max-w-[1360px] mx-auto px-5 sm:px-8 py-16 border-t border-outline">
        <div class="rounded-card bg-surface-container border border-outline overflow-hidden grid grid-cols-1 lg:grid-cols-2">
            <div class="p-8 sm:p-14 flex flex-col justify-center gap-5">
                <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text">Built in Dhaka</p>
                <h2 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface">More than just <span class="text-iron-red">a gym</span></h2>
                <p class="font-body text-body-lg text-on-surface-muted text-pretty">IRONHOUSE pairs heavy-duty training kit with coached shifts and live progress tracking, so every rep, measurement and milestone stays accountable.</p>
                <div class="pt-2">
                    <a href="login.php" class="inline-flex items-center gap-2 rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-7 py-3 font-label text-label-lg transition-colors duration-state-change">Open Member Portal <?= icon('arrow_forward', 'text-title-md') ?></a>
                </div>
            </div>
            <div class="relative min-h-[320px]">
                <img src="<?= e(img('about')) ?>" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-r from-surface-container via-transparent to-transparent"></div>
            </div>
        </div>
    </section>

    <section id="join" class="max-w-[1360px] mx-auto px-5 sm:px-8 py-16 border-t border-outline grid grid-cols-1 lg:grid-cols-2 gap-10 items-start scroll-mt-20">
        <div class="flex flex-col gap-5">
            <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text">Start today</p>
            <h2 class="font-display text-display-lg-mobile sm:text-display-lg uppercase text-on-surface">Ready to <span class="text-iron-red">join?</span></h2>
            <p class="font-body text-body-lg text-on-surface-muted text-pretty">Leave your details and the front desk will call you to book a free trial session and set up your membership.</p>
            <ul class="flex flex-col gap-3 font-body text-body-md text-on-surface">
                <li class="flex items-center gap-3"><?= icon('call', 'text-iron-red') ?> We call back within one working day</li>
                <li class="flex items-center gap-3"><?= icon('fitness_center', 'text-iron-red') ?> First session with a trainer is free</li>
                <li class="flex items-center gap-3"><?= icon('location_on', 'text-iron-red') ?> Banani, Dhaka · 08:00 to 20:00 daily</li>
            </ul>
        </div>
        <div class="rounded-card bg-surface-container border border-outline p-6 sm:p-8">
            <?php if (isset($_GET['sent'])): ?>
                <div class="flex flex-col items-start gap-3 py-6">
                    <?= icon('check_circle', 'text-success text-display-lg') ?>
                    <h3 class="font-headline text-headline-md uppercase text-on-surface">Thanks, we got it</h3>
                    <p class="font-body text-body-md text-on-surface-muted">The front desk will call you soon. You can also walk in any day between 08:00 and 20:00.</p>
                </div>
            <?php else: ?>
                <form method="POST" action="index.php#join" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <?php if ($formError): ?><p role="alert" class="sm:col-span-2 rounded-md bg-iron-red-tint text-iron-red-text px-4 py-3 font-body text-body-md"><?= e($formError) ?></p><?php endif; ?>
                    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Name</span><input type="text" name="name" maxlength="100" class="field" required autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></label>
                    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Phone</span><input type="tel" name="phone" maxlength="20" class="field" required autocomplete="tel" placeholder="01XXX-XXXXXX" value="<?= e($_POST['phone'] ?? '') ?>"></label>
                    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Email <span class="text-on-surface-muted">(optional)</span></span><input type="email" name="email" maxlength="255" class="field" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
                    <label class="flex flex-col gap-1.5"><span class="font-label text-label-md text-on-surface">Plan</span>
                        <select name="plan_id" class="field"><option value="0">Not sure yet</option><?php foreach ($plans as $p): ?><option value="<?= e($p['Plan_id']) ?>" <?= $pickedPlan === (int) $p['Plan_id'] ? 'selected' : '' ?>><?= e($p['Name']) ?> · ৳<?= number_format((float) $p['Amount']) ?></option><?php endforeach; ?></select></label>
                    <label class="flex flex-col gap-1.5 sm:col-span-2"><span class="font-label text-label-md text-on-surface">Message <span class="text-on-surface-muted">(optional)</span></span><textarea name="message" rows="3" maxlength="1000" class="field" placeholder="Goals, questions, best time to call"><?= e($_POST['message'] ?? '') ?></textarea></label>
                    <label class="hidden" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    <button type="submit" name="enquiry" value="1" class="sm:col-span-2 inline-flex items-center justify-center gap-2 rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-6 py-3.5 font-label text-label-lg transition-colors duration-state-change"><?= icon('send', 'text-title-lg') ?> Send enquiry</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>

<footer id="contact" class="bg-surface-container border-t border-outline">
    <div class="max-w-[1360px] mx-auto px-5 sm:px-8 py-12 grid grid-cols-1 md:grid-cols-4 gap-8">
        <div class="flex flex-col gap-3">
            <?php brand(); ?>
            <p class="font-body text-body-sm text-on-surface-muted">Strength, conditioning and measurable progress in the heart of Dhaka.</p>
        </div>
        <div class="flex flex-col gap-2">
            <h3 class="font-label text-label-md uppercase text-on-surface">Address</h3>
            <p class="font-body text-body-sm text-on-surface-muted">Banani, Dhaka, Bangladesh</p>
        </div>
        <div class="flex flex-col gap-2">
            <h3 class="font-label text-label-md uppercase text-on-surface">Training hours</h3>
            <p class="font-body text-body-sm text-on-surface-muted tabular-nums">Daily: 08:00 to 20:00</p>
        </div>
        <div class="flex flex-col gap-2">
            <h3 class="font-label text-label-md uppercase text-on-surface">Join</h3>
            <p class="font-body text-body-sm text-on-surface-muted"><a href="#join" class="text-iron-red-text hover:underline">Send an enquiry</a> or visit the front desk to register.</p>
        </div>
    </div>
</footer>
</body>
</html>
