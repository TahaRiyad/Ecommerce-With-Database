<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid contact request'];
    header('location:../contact.php');
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
$errors = [];
if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Name is required';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Enter a valid email';
if ($subject === '' || mb_strlen($subject) > 190) $errors[] = 'Subject is required';
if ($message === '' || mb_strlen($message) > 5000) $errors[] = 'Message is required';

if (empty($errors)) {
    try {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $subject, $message);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['success'] = ['Your message has been sent successfully'];
        header('location:../contact.php');
        exit;
    } catch (Throwable $e) {
        error_log('Contact message failed: ' . $e->getMessage());
        $errors[] = 'Could not send your message, please try again';
    }
}
$_SESSION['errors'] = $errors;
header('location:../contact.php');
exit;
