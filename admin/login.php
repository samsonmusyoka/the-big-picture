<?php
/**
 * Admin sign-in.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if (admin_user()) {
    admin_redirect('index.php');
}

$error = '';
$identifier = '';

if (is_post()) {
    $identifier = post_string('identifier', 190);
    $password = is_string($_POST['password'] ?? null) ? (string) $_POST['password'] : '';

    if (!verify_csrf()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $result = admin_login($identifier, $password);
        if ($result['ok']) {
            flash('success', $result['message']);
            admin_redirect('index.php');
        }
        $error = $result['message'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#091219">
    <title>Admin sign in | The Big Picture</title>
    <link rel="icon" href="<?= e(asset('assets/img/site/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-login-body">
<main class="admin-login" aria-labelledby="login-title">
    <section class="admin-login-brand" aria-label="The Big Picture">
        <div class="admin-login-map" aria-hidden="true"></div>
        <a class="admin-brand admin-brand-login" href="<?= e(url('/')) ?>">
            <img src="<?= e(asset('assets/img/site/logo-mark.svg')) ?>" alt="" width="46" height="46">
            <span><strong>The Big Picture</strong><small>The Big Picture Explained</small></span>
        </a>
        <div class="admin-login-pitch">
            <p class="eyebrow eyebrow-gold">Editorial desk</p>
            <h1>Every film, map and explainer — under one roof.</h1>
            <p>Sign in to manage episodes, chapters, sources, explainers, products, orders and the words that hold the brand together.</p>
        </div>
        <p class="admin-login-quote">“See the connections behind the headlines.”</p>
    </section>

    <section class="admin-login-panel">
        <div class="admin-login-card">
            <p class="eyebrow eyebrow-gold">Secure access</p>
            <h2 id="login-title">Sign in to the admin panel</h2>
            <p class="admin-login-sub">Use your admin username or email address. Sessions expire automatically after a period of inactivity.</p>

            <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form action="<?= e(admin_url('login.php')) ?>" method="post" class="admin-form admin-login-form" autocomplete="on">
                <?= csrf_field() ?>
                <div class="form-row">
                    <label for="login-identifier">Username or email</label>
                    <input type="text" id="login-identifier" name="identifier" value="<?= e($identifier) ?>" maxlength="190" required autocomplete="username" autofocus>
                </div>
                <div class="form-row">
                    <label for="login-password">Password</label>
                    <input type="password" id="login-password" name="password" required autocomplete="current-password" maxlength="200">
                </div>
                <button type="submit" class="btn btn-primary btn-large btn-block">Sign in <span aria-hidden="true">→</span></button>
            </form>

            <ul class="admin-login-notes">
                <li>Sign-in attempts are rate-limited by IP address and username.</li>
                <li>Passwords are stored only as one-way bcrypt/Argon2 hashes.</li>
                <li>All admin forms are protected by CSRF tokens.</li>
            </ul>
            <p class="admin-login-back"><a href="<?= e(url('/')) ?>"><span aria-hidden="true">←</span> Back to The Big Picture</a></p>
        </div>
    </section>
</main>
</body>
</html>
