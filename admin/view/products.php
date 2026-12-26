<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, ['', 'active', 'inactive', 'low_stock', 'out_of_stock'], true)) $status = '';

$where = [];
$params = [];
$types = '';
if ($search !== '') {
    $where[] = '(products.title LIKE ? OR categories.name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
    $types .= 'ss';
}
if ($status === 'active') $where[] = 'products.is_active = 1';
if ($status === 'inactive') $where[] = 'products.is_active = 0';
if ($status === 'low_stock') $where[] = 'products.quantity BETWEEN 1 AND 5';
if ($status === 'out_of_stock') $where[] = 'products.quantity = 0';
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = mysqli_prepare($conn, "SELECT products.*, categories.name AS category_name FROM products JOIN categories ON categories.id = products.category_id $whereSql ORDER BY products.id DESC");
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

include 'header.php';
include 'sidebar.php';
include 'navbar.php';
?>
<div class="container-fluid page-body-wrapper"><div class="row w-100 m-0"><div class="content-wrapper">
<div class="card"><div class="card-body">
<h3 class="card-title">All Products</h3>
<?php include '../../inc/errors.php'; ?>
<?php include '../../inc/success.php'; ?>
<a href="addProduct.php" class="btn btn-success mb-3">Add Product</a>
<form method="GET" class="row mb-4">
    <div class="col-md-5"><input type="text" name="q" class="form-control" placeholder="Search product or category" value="<?= e($search) ?>"></div>
    <div class="col-md-4"><select name="status" class="form-control">
        <option value="">All products</option>
        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        <option value="low_stock" <?= $status === 'low_stock' ? 'selected' : '' ?>>Low stock (1-5)</option>
        <option value="out_of_stock" <?= $status === 'out_of_stock' ? 'selected' : '' ?>>Out of stock</option>
    </select></div>
    <div class="col-md-3"><button type="submit" class="btn btn-primary">Search</button> <a href="products.php" class="btn btn-secondary">Reset</a></div>
</form>
<div class="table-responsive"><table class="table table-bordered table-striped">
<thead><tr><th>ID</th><th>Image</th><th>Title</th><th>Category</th><th>Price</th><th>Quantity</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php if (mysqli_num_rows($products) > 0): ?>
<?php while ($product = mysqli_fetch_assoc($products)): ?>
<tr>
<td><?= (int) $product['id'] ?></td>
<td><img src="../upload/products/<?= e(basename($product['image'])) ?>" width="70" alt="<?= e($product['title']) ?>"></td>
<td><?= e($product['title']) ?></td>
<td><?= e($product['category_name']) ?></td>
<td><?= number_format((float) $product['price'], 2) ?> EGP</td>
<td><?= (int) $product['quantity'] ?></td>
<td><span class="badge <?= !empty($product['is_active']) ? 'badge-success' : 'badge-secondary' ?>"><?= !empty($product['is_active']) ? 'Active' : 'Inactive' ?></span>
<?php if ((int) $product['quantity'] === 0): ?><span class="badge badge-danger">Out of stock</span><?php elseif ((int) $product['quantity'] <= 5): ?><span class="badge badge-warning">Low stock</span><?php endif; ?></td>
<td><a href="editProduct.php?id=<?= (int) $product['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
<form action="../handle/handleDeleteProduct.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this product?');">
<?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
<button type="submit" class="btn btn-danger btn-sm">Delete</button></form></td>
</tr>
<?php endwhile; ?>
<?php else: ?><tr><td colspan="8" class="text-center">No products found</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
</div></div></div>
<?php include 'footer.php'; ?>
