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
    header('location:../view/addProduct.php');
    exit;
}

[$categoryId, $title, $description, $price, $quantity, $isActive, $errors] = validateProductInput($conn);
$image = $_FILES['img'] ?? ['error' => UPLOAD_ERR_NO_FILE];
$imageCheck = validateProductImage($image, true);
if ($imageCheck['error']) $errors[] = $imageCheck['error'];

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header('location:../view/addProduct.php');
    exit;
}

$imageName = bin2hex(random_bytes(16)) . '.' . $imageCheck['extension'];
$imagePath = productImageDirectory() . $imageName;
if (!move_uploaded_file($image['tmp_name'], $imagePath)) {
    $_SESSION['errors'] = ['Failed to upload product image'];
    header('location:../view/addProduct.php');
    exit;
}

try {
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'issdisi', $categoryId, $title, $description, $price, $quantity, $imageName, $isActive);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['success'] = ['Product added successfully'];
    header('location:../view/products.php');
} catch (Throwable $e) {
    deleteProductImage($imageName);
    error_log('Add product failed: ' . $e->getMessage());
    $_SESSION['errors'] = ['Could not add product'];
    header('location:../view/addProduct.php');
}
exit;
