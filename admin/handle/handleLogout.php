<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid logout request'];
    header('location:../view/layout.php');
    exit;
}

unset($_SESSION['logged_admin'], $_SESSION['logged_user']);
session_regenerate_id(true);
rotateCsrfToken();
$_SESSION['success'] = ['Logged out successfully'];
header('location:../view/login.php');
exit;
