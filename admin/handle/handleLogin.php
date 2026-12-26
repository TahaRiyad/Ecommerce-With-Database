<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../../config/db.php';
require_once '../../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../view/login.php');
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$errors = [];

if (!verifyCsrfToken()) {
    $errors[] = 'Invalid form token, please try again';
}
if ($email === '' || $password === '') {
    $errors[] = 'Email and password are required';
}

if (empty($errors)) {
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, username, email, password, role
             FROM users WHERE email = ? AND role = 'admin' LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            rotateCsrfToken();
            $_SESSION['logged_admin'] = [
                'id' => (int) $admin['id'],
                'username' => $admin['username'],
            ];
            $_SESSION['logged_user'] = [
                'id' => (int) $admin['id'],
                'username' => $admin['username'],
                'email' => $admin['email'],
                'role' => $admin['role'],
            ];
            header('location:../view/layout.php');
            exit;
        }
        $errors[] = 'Invalid email or password';
    } catch (Throwable $e) {
        error_log('Admin login failed: ' . $e->getMessage());
        $errors[] = 'Login failed, please try again';
    }
}

$_SESSION['errors'] = $errors;
$_SESSION['email'] = $email;
header('location:../view/login.php');
exit;
