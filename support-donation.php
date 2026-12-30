<?php
/**
 * Demo donation endpoint — records a DEMO pledge only. No payment is processed.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('/support#donate');
}

if (!verify_csrf()) {
    flash('error', 'Your session expired. Please try again.');
    redirect('/support#donate');
}

if (post_string('website', 100) !== '') {
    flash('success', 'Demo pledge recorded. Thank you — no payment was taken.');
    redirect('/support?donated=1#donate');
}

$choice = post_string('amount_choice', 10);
$allowedPresets = ['10', '25', '50', '100', 'custom'];
if (!in_array($choice, $allowedPresets, true)) {
    $choice = '25';
}

$amount = (float) $choice;
if ($choice === 'custom') {
    $raw = $_POST['custom_amount'] ?? '';
    $amount = is_numeric($raw) ? (float) $raw : 0.0;
    if ($amount < 1 || $amount > 5000) {
        flash('error', 'Please enter a custom amount between $1 and $5,000.');
        redirect('/support#donate');
    }
}
$amount = round($amount, 2);
if ($amount < 1 || $amount > 5000) {
    flash('error', 'Please choose a valid contribution amount.');
    redirect('/support#donate');
}

$frequency = post_string('frequency', 10) === 'monthly' ? 'monthly' : 'one_time';
$name = post_string('name', 100);
$email = strtolower(post_string('email', 190));
$message = post_string('message', 400);

if ($email !== '' && !valid_email($email)) {
    flash('error', 'The email address you entered does not look valid. You can leave it blank to pledge anonymously.');
    redirect('/support#donate');
}

try {
    $stmt = db()->prepare(
        'INSERT INTO support_donations (name, email, amount, frequency, message, status)
         VALUES (:name, :email, :amount, :frequency, :message, "demo_recorded")'
    );
    $stmt->execute([
        ':name' => $name !== '' ? $name : null,
        ':email' => $email !== '' ? $email : null,
        ':amount' => $amount,
        ':frequency' => $frequency,
        ':message' => $message !== '' ? $message : null,
    ]);
    $label = $frequency === 'monthly' ? 'monthly' : 'one-time';
    flash('success', 'Demo pledge recorded: ' . money($amount) . ' ' . $label . '. Thank you — no payment was taken and no card details were collected.');
} catch (Throwable $e) {
    error_log('[TBP] Demo pledge failed: ' . $e->getMessage());
    flash('error', 'We could not record your demo pledge just now. Please try again in a moment.');
}

redirect('/support?donated=1#donate');
