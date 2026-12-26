<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';
require_once '../../helpers/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid product request'];
    header('location:../view/products.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['errors'] = ['Invalid product ID'];
    header('location:../view/products.php');
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT p.image, COUNT(oi.id) AS order_items_count
     FROM products p
     LEFT JOIN order_items oi ON oi.product_id = p.id
     WHERE p.id = ?
     GROUP BY p.id
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    $_SESSION['errors'] = ['Product not found'];
    header('location:../view/products.php');
    exit;
}

if ((int) $product['order_items_count'] > 0) {
    $_SESSION['errors'] = ['This product exists in previous orders, so it cannot be deleted. Deactivate it instead.'];
    header('location:../view/products.php');
    exit;
}

try {
    $stmt = mysqli_prepare($conn, 'DELETE FROM products WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($deleted) deleteProductImage($product['image']);
    $_SESSION[$deleted ? 'success' : 'errors'] = [$deleted ? 'Product deleted successfully' : 'Product not found'];
} catch (Throwable $e) {
    error_log('Delete product failed: ' . $e->getMessage());
    $_SESSION['errors'] = ['Could not delete product'];
}
header('location:../view/products.php');
exit;
