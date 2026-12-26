<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../signup.php');
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$errors = [];

if (!verifyCsrfToken()) {
    $errors[] = 'Invalid form token, please try again';
}
if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
    $errors[] = 'Username must be 3-20 letters, numbers or underscores';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors[] = 'Invalid email';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters';
}
if ($phone === '' || mb_strlen($phone) > 20 || !preg_match('/^[0-9+\s()-]+$/', $phone)) {
    $errors[] = 'Enter a valid phone number';
}
if ($address === '' || mb_strlen($address) > 500) {
    $errors[] = 'Address is required';
}

if (empty($errors)) {
    try {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO users (username, email, password, phone, address, role)
             VALUES (?, ?, ?, ?, ?, \'customer\')'
        );
        mysqli_stmt_bind_param($stmt, 'sssss', $username, $email, $hashedPassword, $phone, $address);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['success'] = ['Registration successful. Please login.'];
        header('location:../login.php');
        exit;
    } catch (mysqli_sql_exception $e) {
        $errors[] = $e->getCode() === 1062 ? 'Email already exists' : 'Registration failed';
    }
}

$_SESSION['errors'] = $errors;
$_SESSION['username'] = $username;
$_SESSION['email'] = $email;
$_SESSION['phone'] = $phone;
$_SESSION['address'] = $address;
header('location:../signup.php');
exit;
