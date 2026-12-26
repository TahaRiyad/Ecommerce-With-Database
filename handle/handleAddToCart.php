<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    header('location:../shop.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
if ($quantity === false || $quantity === null) {
    $quantity = 1;
}

if ($id === false || $id === null || $id <= 0 || $quantity <= 0) {
    $_SESSION['errors'] = ['Invalid product or quantity'];
    header('location:../shop.php');
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT id, title, price, image, quantity, is_active
     FROM products
     WHERE id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product || !(int) $product['is_active']) {
    $_SESSION['errors'] = ['Product does not exist'];
    header('location:../shop.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$currentQuantity = (int) ($_SESSION['cart'][$id]['cart_quantity'] ?? 0);
$newQuantity = $currentQuantity + $quantity;

if ($newQuantity > (int) $product['quantity']) {
    $_SESSION['errors'] = [
        'Only ' . (int) $product['quantity'] . ' item(s) available for ' . $product['title']
    ];
    header('location:../product.php?id=' . $id);
    exit;
}

$_SESSION['cart'][$id] = [
    'title' => $product['title'],
    'price' => $product['price'],
    'image' => $product['image'],
    'cart_quantity' => $newQuantity,
];

$_SESSION['success'] = ['Product added to cart successfully'];
header('location:../product.php?id=' . $id);
exit;
