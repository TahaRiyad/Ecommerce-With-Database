<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';

$redirect = '../index.php';
$refererPath = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
if (is_string($refererPath) && preg_match('#/([a-zA-Z0-9_-]+\.php)$#', $refererPath, $m)) {
    $redirect = '../' . $m[1];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid newsletter request'];
    header('location:' . $redirect);
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $_SESSION['errors'] = ['Enter a valid email address'];
    header('location:' . $redirect);
    exit;
}

try {
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO newsletter_subscribers (email) VALUES (?)
         ON DUPLICATE KEY UPDATE is_active = 1, updated_at = CURRENT_TIMESTAMP'
    );
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['success'] = ['Thanks for subscribing to our newsletter'];
} catch (Throwable $e) {
    error_log('Newsletter signup failed: ' . $e->getMessage());
    $_SESSION['errors'] = ['Newsletter signup failed, please try again'];
}
header('location:' . $redirect);
exit;
