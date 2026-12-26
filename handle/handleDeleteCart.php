<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid cart request'];
    header('location:../cart.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id && isset($_SESSION['cart'][$id])) {
    unset($_SESSION['cart'][$id]);
    $_SESSION['success'] = ['Product removed from cart'];
} else {
    $_SESSION['errors'] = ['Product not found in cart'];
}
header('location:../cart.php');
exit;
