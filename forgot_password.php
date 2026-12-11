<?php
// No email server on free hosting, so a reset goes through the admin: we log the request and the admin sets a temporary password.
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
require_once('includes/db_connect.php');
require_once('includes/layout.php');

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } else {
        // One open request per account. Same answer whether or not the email exists, so this can't be used to find accounts.
        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("
            INSERT INTO password_reset_request (User_ID, Requested_at)
            SELECT u.ID, ? FROM user u
            WHERE u.Email = ? AND NOT EXISTS (SELECT 1 FROM password_reset_request p WHERE p.User_ID = u.ID AND p.Resolved_at IS NULL)
        ");
        $stmt->bind_param("ss", $now, $email);
        $stmt->execute();
        $sent = true;
    }
}

page_head('Forgot password', '', 'min-h-screen relative flex items-center justify-center p-6');
?>
<img src="<?= e(img('login')) ?>" alt="" class="fixed inset-0 w-full h-full object-cover">
<div class="fixed inset-0 bg-surface/85"></div>
<main class="relative z-10 w-full max-w-md rounded-card bg-surface-container border border-outline p-8 lg:p-10 flex flex-col gap-6">
    <a href="index.php"><?php brand('lg'); ?></a>
    <div class="flex flex-col gap-3">
        <h1 class="font-display text-display-lg uppercase text-on-surface">Forgot <span class="text-iron-red">password</span></h1>
        <?php if ($sent): ?>
            <p class="font-body text-body-md text-on-surface">Request sent. If that email has an account, the admin will set a temporary password for you.</p>
            <p class="font-body text-body-md text-on-surface-muted">Collect it at the front desk (open 08:00–20:00), then change it from your profile after you log in.</p>
        <?php else: ?>
            <p class="font-body text-body-md text-on-surface-muted">Enter your account email. The admin will set a temporary password that you can collect at the front desk.</p>
        <?php endif; ?>
    </div>
    <?php if (!$sent): ?>
        <?php alerts('', $error); ?>
        <form method="POST" class="flex flex-col gap-5">
            <label class="flex flex-col gap-2"><span class="font-label text-label-md text-on-surface">Email</span>
                <input type="email" name="email" class="field" value="<?= e($_POST['email'] ?? '') ?>" required autofocus autocomplete="username" placeholder="you@example.com"></label>
            <button type="submit" class="<?= BTN ?> w-full py-3.5">Send request</button>
        </form>
    <?php endif; ?>
    <a href="login.php" class="font-label text-label-lg text-iron-red-text hover:underline inline-flex items-center gap-1"><?= icon('arrow_back', 'text-body-lg') ?> Back to log in</a>
</main>
</body>
</html>
