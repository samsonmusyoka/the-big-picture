<?php
/**
 * Admin sign-out (POST + CSRF).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if (!is_post()) {
    if (admin_user()) {
        admin_redirect('index.php');
    }
    admin_redirect('login.php');
}

require_csrf();
admin_logout();
flash('success', 'You have been signed out securely.');
admin_redirect('login.php');
