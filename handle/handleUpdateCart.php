<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid cart request'];
    header('location:../cart.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$id || $quantity === false || $quantity === null || $quantity < 0 || !isset($_SESSION['cart'][$id])) {
    $_SESSION['errors'] = ['Invalid cart item'];
    header('location:../cart.php');
    exit;
}

if ($quantity === 0) {
    unset($_SESSION['cart'][$id]);
    $_SESSION['success'] = ['Product removed from cart'];
    header('location:../cart.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT title, quantity, is_active FROM products WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product || !(int) $product['is_active']) {
    unset($_SESSION['cart'][$id]);
    $_SESSION['errors'] = ['Product is no longer available'];
} elseif ($quantity > (int) $product['quantity']) {
    $_SESSION['errors'] = ['Only ' . (int) $product['quantity'] . ' item(s) available for ' . $product['title']];
} else {
    $_SESSION['cart'][$id]['cart_quantity'] = $quantity;
    $_SESSION['success'] = ['Cart updated'];
}
header('location:../cart.php');
exit;
