<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid logout request'];
    header('location:../index.php');
    exit;
}

unset($_SESSION['logged_user'], $_SESSION['logged_admin']);
session_regenerate_id(true);
rotateCsrfToken();
$_SESSION['success'] = ['Logged out successfully'];
header('location:../login.php');
exit;
