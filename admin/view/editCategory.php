<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['errors'] = ['Invalid category ID'];
    header('location:listCategory.php');
    exit;
}
$stmt = mysqli_prepare($conn, 'SELECT * FROM categories WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$category = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$category) {
    $_SESSION['errors'] = ['Category not found'];
    header('location:listCategory.php');
    exit;
}
include 'header.php';
include 'sidebar.php';
include 'navbar.php';
?>
<div class="container-fluid page-body-wrapper">
    <div class="row w-100 m-0"><div class="content-wrapper">
        <div class="card col-lg-6 mx-auto"><div class="card-body">
            <h3 class="card-title">Edit Category</h3>
            <?php include '../../inc/errors.php'; ?>
            <?php include '../../inc/success.php'; ?>
            <form method="POST" action="../handle/handleEditCategory.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" class="form-control" maxlength="100" required value="<?= e($category['name']) ?>">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" maxlength="1000"><?= e($category['description'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Update Category</button>
                <a href="listCategory.php" class="btn btn-secondary">Back</a>
            </form>
        </div></div>
    </div></div>
</div>
<?php include 'footer.php'; ?>
