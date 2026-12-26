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
$name = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$errors = [];
if (!$id) $errors[] = 'Invalid category ID';
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Name must be 2-100 characters';
if (mb_strlen($description) > 1000) $errors[] = 'Description is too long';

if (empty($errors)) {
    try {
        $stmt = mysqli_prepare($conn, 'UPDATE categories SET name = ?, description = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'ssi', $name, $description, $id);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['success'] = [$affected >= 0 ? 'Category updated successfully' : 'Category not found'];
        header('location:../view/listCategory.php');
        exit;
    } catch (mysqli_sql_exception $e) {
        $errors[] = $e->getCode() === 1062 ? 'Category already exists' : 'Could not update category';
    }
}
$_SESSION['errors'] = $errors;
header('location:../view/editCategory.php?id=' . (int) $id);
exit;
