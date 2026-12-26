<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';
require_once '../../helpers/upload.php';
require_once '../../helpers/product.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid product request'];
    header('location:../view/products.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
[$categoryId, $title, $description, $price, $quantity, $isActive, $errors] = validateProductInput($conn);
if (!$id) $errors[] = 'Invalid product ID';

$image = $_FILES['img'] ?? ['error' => UPLOAD_ERR_NO_FILE];
$hasNewImage = ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$imageCheck = validateProductImage($image, false);
if ($imageCheck['error']) $errors[] = $imageCheck['error'];

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header('location:../view/editProduct.php?id=' . (int) $id);
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT image FROM products WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$product) {
    $_SESSION['errors'] = ['Product not found'];
    header('location:../view/products.php');
    exit;
}

$oldImage = $product['image'];
$newImage = $oldImage;
if ($hasNewImage) {
    $newImage = bin2hex(random_bytes(16)) . '.' . $imageCheck['extension'];
    if (!move_uploaded_file($image['tmp_name'], productImageDirectory() . $newImage)) {
        $_SESSION['errors'] = ['Image upload failed'];
        header('location:../view/editProduct.php?id=' . $id);
        exit;
    }
}

try {
    $stmt = mysqli_prepare(
        $conn,
        'UPDATE products
         SET category_id = ?, title = ?, description = ?, price = ?, quantity = ?, image = ?, is_active = ?
         WHERE id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'issdisii', $categoryId, $title, $description, $price, $quantity, $newImage, $isActive, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($hasNewImage && $oldImage !== $newImage) {
        deleteProductImage($oldImage);
    }
    $_SESSION['success'] = ['Product updated successfully'];
    header('location:../view/products.php');
} catch (Throwable $e) {
    if ($hasNewImage) deleteProductImage($newImage);
    error_log('Edit product failed: ' . $e->getMessage());
    $_SESSION['errors'] = ['Could not update product'];
    header('location:../view/editProduct.php?id=' . $id);
}
exit;
