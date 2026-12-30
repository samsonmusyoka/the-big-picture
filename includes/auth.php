<?php
/**
 * Admin authentication, role-based access and login throttling.
 */
declare(strict_types=1);

function admin_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['admin_id'],
        'name' => (string) ($_SESSION['admin_name'] ?? ''),
        'username' => (string) ($_SESSION['admin_username'] ?? ''),
        'email' => (string) ($_SESSION['admin_email'] ?? ''),
        'role' => (string) ($_SESSION['admin_role'] ?? ''),
        'last_activity' => (int) ($_SESSION['admin_last_activity'] ?? 0),
    ];
}

function admin_role_label(string $role): string
{
    return match ($role) {
        'super_admin' => 'Super Admin',
        'editor' => 'Editor',
        'shop_manager' => 'Shop Manager',
        default => 'Unknown',
    };
}

/** Capability map — keep in sync with navigation in admin/includes/header.php. */
function admin_can(string $capability): bool
{
    $role = admin_user()['role'] ?? '';
    $matrix = [
        'super_admin' => ['*'],
        'editor' => ['dashboard', 'episodes', 'articles', 'categories', 'announcements', 'social', 'messages', 'subscribers'],
        'shop_manager' => ['dashboard', 'products', 'orders'],
    ];
    $allowed = $matrix[$role] ?? [];
    return in_array('*', $allowed, true) || in_array($capability, $allowed, true);
}

function require_admin(array $roles = []): array
{
    $user = admin_user();
    if (!$user) {
        flash('error', 'Please sign in to continue.');
        redirect('/admin/login.php');
    }

    $idleLimit = max(5, (int) config('security.admin_idle_minutes', 120)) * 60;
    if ($user['last_activity'] > 0 && (time() - $user['last_activity']) > $idleLimit) {
        admin_logout();
        flash('error', 'Your session timed out. Please sign in again.');
        redirect('/admin/login.php');
    }
    $_SESSION['admin_last_activity'] = time();

    if ($roles !== [] && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Access denied | The Big Picture Admin</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#091219;color:#F5F7F6;font-family:system-ui,sans-serif;padding:2rem}main{max-width:520px;text-align:center}h1{font-family:Georgia,serif;font-size:2.2rem;margin:.5rem 0 1rem}p{color:#9DB1B6;line-height:1.7}a{display:inline-block;margin-top:1rem;background:#EEB945;color:#091219;padding:.8rem 1.4rem;border-radius:999px;font-weight:700;text-decoration:none}</style></head><body><main><p style="color:#EEB945;letter-spacing:.18em;text-transform:uppercase;font-size:.75rem">The Big Picture Admin</p><h1>You do not have access to this area.</h1><p>Your account role does not include permission to view or change this resource.</p><a href="' . e(url('/admin/index.php')) . '">Back to dashboard</a></main></body></html>';
        exit;
    }

    return $user;
}

function login_is_throttled(string $ipHash, string $username): bool
{
    $minutes = max(1, (int) config('security.login_lockout_minutes', 15));
    $max = max(1, (int) config('security.login_max_attempts', 5));
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM admin_login_attempts
         WHERE success = 0
           AND attempted_at >= (NOW() - INTERVAL ' . $minutes . ' MINUTE)
           AND (ip_hash = :ip OR username = :username)'
    );
    $stmt->execute([':ip' => $ipHash, ':username' => $username]);
    return (int) $stmt->fetchColumn() >= $max;
}

function login_record_attempt(string $ipHash, string $username, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO admin_login_attempts (ip_hash, username, success) VALUES (:ip, :username, :success)');
    $stmt->execute([':ip' => $ipHash, ':username' => $username, ':success' => $success ? 1 : 0]);

    // Lightweight cleanup of entries older than 30 days.
    if (random_int(1, 20) === 1) {
        db()->exec('DELETE FROM admin_login_attempts WHERE attempted_at < (NOW() - INTERVAL 30 DAY)');
    }
}

/**
 * Attempt an admin sign-in.
 * @return array{ok:bool,message:string}
 */
function admin_login(string $identifier, string $password): array
{
    $identifier = strtolower(trim($identifier));
    $ipHash = client_ip_hash();

    if ($identifier === '' || $password === '') {
        return ['ok' => false, 'message' => 'Enter your username and password.'];
    }

    if (login_is_throttled($ipHash, $identifier)) {
        $minutes = (int) config('security.login_lockout_minutes', 15);
        return ['ok' => false, 'message' => 'Too many failed attempts. Please wait ' . $minutes . ' minutes before trying again.'];
    }

    $stmt = db()->prepare('SELECT * FROM admin_users WHERE (username = :username OR email = :email) AND is_active = 1 LIMIT 1');
    $stmt->execute([':username' => $identifier, ':email' => $identifier]);
    $admin = $stmt->fetch();

    // Always run a hash verification to keep timing broadly consistent.
    $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $valid = password_verify($password, $hash);

    if (!$admin || !$valid) {
        login_record_attempt($ipHash, $identifier, false);
        return ['ok' => false, 'message' => 'Those credentials did not match an active admin account.'];
    }

    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = db()->prepare('UPDATE admin_users SET password_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $admin['id']]);
    }

    db()->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $admin['id']]);
    db()->prepare('DELETE FROM admin_login_attempts WHERE success = 0 AND (ip_hash = :ip OR username = :username)')
        ->execute([':ip' => $ipHash, ':username' => $identifier]);
    login_record_attempt($ipHash, $identifier, true);

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_name'] = (string) $admin['name'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    $_SESSION['admin_email'] = (string) $admin['email'];
    $_SESSION['admin_role'] = (string) $admin['role'];
    $_SESSION['admin_last_activity'] = time();
    csrf_rotate();

    return ['ok' => true, 'message' => 'Welcome back, ' . $admin['name'] . '.'];
}

function admin_logout(): void
{
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        $_SESSION['admin_username'],
        $_SESSION['admin_email'],
        $_SESSION['admin_role'],
        $_SESSION['admin_last_activity']
    );
    session_regenerate_id(true);
    csrf_rotate();
}
