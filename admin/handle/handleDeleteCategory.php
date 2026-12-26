<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid category request'];
    header('location:../view/listCategory.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['errors'] = ['Invalid category ID'];
    header('location:../view/listCategory.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM products WHERE category_id = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$productCount = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

if ($productCount > 0) {
    $_SESSION['errors'] = ['Cannot delete a category that contains ' . $productCount . ' product(s). Move or delete its products first.'];
    header('location:../view/listCategory.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'DELETE FROM categories WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$deleted = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);
$_SESSION[$deleted ? 'success' : 'errors'] = [$deleted ? 'Category deleted successfully' : 'Category not found'];
header('location:../view/listCategory.php');
exit;
