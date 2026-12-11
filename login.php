<?php
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
require_once('includes/db_connect.php');
require_once('includes/password.php');
require_once('includes/layout.php');

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard_redirect.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT ID, Password, User_type FROM user WHERE Email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_matches($password, $user['Password'])) {
        // Upgrade plain-text seed passwords to a hash on first login.
        if (password_needs_rehash($user['Password'], PASSWORD_DEFAULT)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE user SET Password = ? WHERE ID = ?");
            $up->bind_param("si", $hash, $user['ID']);
            $up->execute();
            $up->close();
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['ID'];
        $_SESSION['User_type'] = $user['User_type'];
        header('Location: dashboard_redirect.php');
        exit();
    }

    $error = "Wrong email or password.";
}

// Demo accounts from the README, so visitors can try each role in one click.
$demo = [
    ['Admin', 'lutfursayem@gmail.com', 'admin123'],
    ['Front Desk', 'nusratjahan@gmail.com', 'rec123'],
    ['Trainer', 'mdjahan@gmail.com', 'trainer123'],
    ['Member', 'tanvirahmed@gmail.com', 'mem1'],
];

page_head('Log in', '', 'min-h-screen grid grid-cols-1 lg:grid-cols-2');
?>
<section class="relative min-h-[360px] lg:min-h-screen overflow-hidden flex flex-col justify-between p-8 lg:p-14 border-b lg:border-b-0 lg:border-r border-outline">
    <img src="<?= e(img('login')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover">
    <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/65 to-surface/35"></div>
    <div class="absolute top-0 left-0 w-28 h-4 stripe-accent opacity-90" aria-hidden="true"></div>
    <a href="index.php" class="relative z-10"><?php brand('lg'); ?></a>
    <div class="relative z-10 max-w-lg flex flex-col gap-4">
        <p class="font-label text-label-md uppercase tracking-widest text-iron-red-text">Dhaka strength club</p>
        <p class="font-display text-[44px] leading-[46px] lg:text-display-xl uppercase text-on-surface text-balance">Discipline <span class="text-iron-red">outlasts</span> motivation.</p>
        <p class="font-body text-body-md text-on-surface-muted">One portal for club operations, shift coaching and member progress.</p>
    </div>
</section>

<main class="flex items-center justify-center p-6 lg:p-16">
    <div class="w-full max-w-md rounded-card bg-surface-container border border-outline p-8 lg:p-10 flex flex-col gap-8">
        <div class="flex flex-col gap-3">
            <h1 class="font-display text-display-lg uppercase text-on-surface">Welcome <span class="text-iron-red">back</span></h1>
            <p class="font-body text-body-md text-on-surface-muted">Sign in with your club account to continue.</p>
        </div>

        <?php alerts('', $error); ?>

        <form method="POST" class="flex flex-col gap-5">
            <fieldset class="flex flex-col gap-2">
                <legend class="font-label text-label-md text-on-surface mb-2">Try a demo account</legend>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <?php foreach ($demo as [$label, $mail, $pass]): ?>
                        <button type="button" data-demo-email="<?= e($mail) ?>" data-demo-password="<?= e($pass) ?>"
                                class="demo-btn rounded-full bg-surface-container-high hover:bg-outline text-on-surface-muted border border-outline px-2.5 py-2.5 font-label text-label-md transition-colors duration-state-change"><?= e($label) ?></button>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <label class="flex flex-col gap-2">
                <span class="font-label text-label-md text-on-surface">Email</span>
                <span class="relative flex items-center">
                    <?= icon('mail', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') ?>
                    <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus autocomplete="username"
                           placeholder="you@example.com"
                           class="w-full rounded-md bg-surface-container-high border-outline text-on-surface placeholder:text-on-surface-muted pl-11 pr-4 py-3 text-body-md focus:border-iron-red focus:ring-1 focus:ring-iron-red">
                </span>
            </label>

            <label class="flex flex-col gap-2">
                <span class="flex items-center justify-between font-label text-label-md text-on-surface">Password <a href="forgot_password.php" class="text-iron-red-text hover:underline">Forgot password?</a></span>
                <span class="relative flex items-center">
                    <?= icon('lock', 'text-iron-red absolute left-3.5 text-title-lg pointer-events-none') ?>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter password"
                           class="w-full rounded-md bg-surface-container-high border-outline text-on-surface placeholder:text-on-surface-muted pl-11 pr-4 py-3 text-body-md focus:border-iron-red focus:ring-1 focus:ring-iron-red">
                </span>
            </label>

            <button type="submit" class="w-full mt-2 inline-flex items-center justify-center rounded-full bg-iron-red hover:bg-iron-red-hover text-on-primary px-6 py-3.5 font-label text-label-lg transition-colors duration-state-change">Log in</button>
        </form>

        <div class="pt-4 border-t border-outline flex items-center gap-3">
            <?= icon('verified_user', 'text-iron-red text-title-lg shrink-0') ?>
            <p class="font-body text-body-sm text-on-surface-muted">Admins, front desk, trainers and members all sign in here.</p>
        </div>
    </div>
</main>
</body>
</html>
