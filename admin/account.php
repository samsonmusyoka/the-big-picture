<?php
/**
 * Admin: manage own profile and password.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
$user = require_admin();
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM admin_users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $user['id']]);
$account = $stmt->fetch();
if (!$account) {
    admin_logout();
    admin_redirect('login.php');
}

$profileErrors = [];
$passwordErrors = [];
$profile = ['name' => $account['name'], 'email' => $account['email']];

if (is_post()) {
    require_csrf();
    $action = post_string('action', 30);

    if ($action === 'update_profile') {
        $profile = [
            'name' => post_string('name', 100),
            'email' => strtolower(post_string('email', 190)),
        ];
        if (mb_strlen($profile['name']) < 2) {
            $profileErrors[] = 'Please enter your full name.';
        }
        if (!valid_email($profile['email'])) {
            $profileErrors[] = 'Please enter a valid email address.';
        }
        if (!$profileErrors) {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE email = :email AND id <> :id');
            $dup->execute([':email' => $profile['email'], ':id' => $user['id']]);
            if ((int) $dup->fetchColumn() > 0) {
                $profileErrors[] = 'That email address is already used by another admin.';
            }
        }
        if (!$profileErrors) {
            $pdo->prepare('UPDATE admin_users SET name = :name, email = :email WHERE id = :id')
                ->execute([':name' => $profile['name'], ':email' => $profile['email'], ':id' => $user['id']]);
            $_SESSION['admin_name'] = $profile['name'];
            $_SESSION['admin_email'] = $profile['email'];
            flash('success', 'Profile updated.');
            admin_redirect('account.php');
        }
    }

    if ($action === 'update_password') {
        $current = is_string($_POST['current_password'] ?? null) ? (string) $_POST['current_password'] : '';
        $new = is_string($_POST['new_password'] ?? null) ? (string) $_POST['new_password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? (string) $_POST['confirm_password'] : '';

        if (!password_verify($current, (string) $account['password_hash'])) {
            $passwordErrors[] = 'Your current password is incorrect.';
        }
        $strength = password_strength_error($new);
        if ($strength !== '') {
            $passwordErrors[] = $strength;
        }
        if ($new !== $confirm) {
            $passwordErrors[] = 'The new password and confirmation do not match.';
        }
        if ($current !== '' && $new !== '' && hash_equals($current, $new)) {
            $passwordErrors[] = 'Choose a new password that is different from your current one.';
        }
        if (!$passwordErrors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admin_users SET password_hash = :hash WHERE id = :id')->execute([':hash' => $hash, ':id' => $user['id']]);
            session_regenerate_id(true);
            csrf_rotate();
            flash('success', 'Password changed. Use your new password the next time you sign in.');
            admin_redirect('account.php');
        }
    }
}

$lastLogin = (string) ($account['last_login_at'] ?? '');
$adminTitle = 'My account';
$adminActive = 'account';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-two-col admin-two-col-even">
    <section class="admin-card">
        <div class="admin-card-head">
            <h2>Profile</h2>
            <span class="badge badge-gold"><?= e(admin_role_label((string) $account['role'])) ?></span>
        </div>
        <p class="admin-card-note">Signed in as <code><?= e($account['username']) ?></code>. Your role controls which areas of the admin panel you can access.</p>
        <?php if ($profileErrors): ?>
        <div class="alert alert-error alert-block" role="alert"><ul><?php foreach ($profileErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form action="<?= e(admin_url('account.php')) ?>" method="post" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            <div class="form-row">
                <label for="acc-name">Full name</label>
                <input type="text" id="acc-name" name="name" value="<?= e($profile['name']) ?>" maxlength="100" required autocomplete="name">
            </div>
            <div class="form-row">
                <label for="acc-email">Email address</label>
                <input type="email" id="acc-email" name="email" value="<?= e($profile['email']) ?>" maxlength="190" required autocomplete="email">
            </div>
            <div class="form-row">
                <label for="acc-username">Username</label>
                <input type="text" id="acc-username" value="<?= e($account['username']) ?>" disabled>
                <p class="field-hint">Usernames can only be changed by a developer in the database.</p>
            </div>
            <button type="submit" class="btn btn-primary">Save profile</button>
        </form>
        <hr class="aside-rule">
        <dl class="admin-detail-list">
            <div><dt>Role</dt><dd><?= e(admin_role_label((string) $account['role'])) ?></dd></div>
            <div><dt>Account created</dt><dd><?= e(format_date($account['created_at'], 'F j, Y')) ?></dd></div>
            <div><dt>Last sign-in</dt><dd><?= $lastLogin ? e(format_date($lastLogin, 'F j, Y · H:i')) : 'First session' ?></dd></div>
        </dl>
    </section>

    <section class="admin-card">
        <div class="admin-card-head"><h2>Change password</h2></div>
        <p class="admin-card-note">Use at least 12 characters with a mix of upper and lower case, numbers and symbols. Never reuse a password from another site.</p>
        <?php if ($passwordErrors): ?>
        <div class="alert alert-error alert-block" role="alert"><ul><?php foreach ($passwordErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form action="<?= e(admin_url('account.php')) ?>" method="post" class="admin-form" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_password">
            <div class="form-row">
                <label for="acc-current">Current password</label>
                <input type="password" id="acc-current" name="current_password" required autocomplete="current-password" maxlength="200">
            </div>
            <div class="form-row">
                <label for="acc-new">New password</label>
                <input type="password" id="acc-new" name="new_password" required autocomplete="new-password" minlength="12" maxlength="200">
            </div>
            <div class="form-row">
                <label for="acc-confirm">Confirm new password</label>
                <input type="password" id="acc-confirm" name="confirm_password" required autocomplete="new-password" minlength="12" maxlength="200">
            </div>
            <button type="submit" class="btn btn-primary">Change password</button>
        </form>
        <hr class="aside-rule">
        <p class="admin-card-note"><strong>Demo install reminder:</strong> if this account still uses the seeded launch password, change it before the site is reachable from the public internet, and update or remove the other seeded demo accounts.</p>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
