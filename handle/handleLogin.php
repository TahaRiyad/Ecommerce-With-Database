<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../login.php');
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
        $stmt = mysqli_prepare($conn, 'SELECT id, username, email, password, role FROM users WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            rotateCsrfToken();
            $_SESSION['logged_user'] = [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            if ($user['role'] === 'admin') {
                $_SESSION['logged_admin'] = [
                    'id' => (int) $user['id'],
                    'username' => $user['username'],
                ];
            }
            $_SESSION['success'] = ['Welcome back, ' . $user['username']];

            $redirect = $_SESSION['after_login_redirect'] ?? '../index.php';
            unset($_SESSION['after_login_redirect']);
            if (!is_string($redirect) || !preg_match('#^\.\./[a-zA-Z0-9_./?=&%-]*$#', $redirect)) {
                $redirect = '../index.php';
            }
            header('location:' . $redirect);
            exit;
        }
        $errors[] = 'Invalid email or password';
    } catch (Throwable $e) {
        error_log('Customer login failed: ' . $e->getMessage());
        $errors[] = 'Login failed, please try again';
    }
}

$_SESSION['errors'] = $errors;
$_SESSION['email'] = $email;
header('location:../login.php');
exit;
