<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$result = mysqli_query(
    $conn,
    'SELECT categories.*, COUNT(products.id) AS products_count
     FROM categories
     LEFT JOIN products ON products.category_id = categories.id
     GROUP BY categories.id
     ORDER BY categories.id DESC'
);
$data = mysqli_fetch_all($result, MYSQLI_ASSOC);

include 'header.php';
include 'sidebar.php';
include 'navbar.php';
?>
<div class="container-fluid page-body-wrapper">
    <div class="row w-100 m-0">
        <div class="content-wrapper">
            <div class="card"><div class="card-body">
                <h3 class="card-title">All Categories</h3>
                <?php include '../../inc/errors.php'; ?>
                <?php include '../../inc/success.php'; ?>
                <a href="addCategory.php" class="btn btn-success mb-3">Add Category</a>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered">
                        <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Products</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if ($data): ?>
                            <?php foreach ($data as $category): ?>
                                <tr>
                                    <td><?= (int) $category['id'] ?></td>
                                    <td><?= e($category['name']) ?></td>
                                    <td><?= e($category['description'] ?? '') ?></td>
                                    <td><?= (int) $category['products_count'] ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="editCategory.php?id=<?= (int) $category['id'] ?>">Edit</a>
                                        <form action="../handle/handleDeleteCategory.php" method="POST" style="display:inline;"
                                              onsubmit="return confirm('Delete this category?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">No categories found</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div></div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
