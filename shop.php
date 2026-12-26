<?php
require_once 'config/db.php';
require_once 'helpers/security.php';

$perPage = 3;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if ($page === false || $page === null || $page < 1) {
    $page = 1;
}
$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
if ($categoryId === false || $categoryId === null || $categoryId < 0) {
    $categoryId = 0;
}
$sort = (string) ($_GET['sort'] ?? 'newest');
$sortOptions = [
    'newest' => 'products.id DESC',
    'oldest' => 'products.id ASC',
    'price_asc' => 'products.price ASC, products.id ASC',
    'price_desc' => 'products.price DESC, products.id DESC',
    'title_asc' => 'products.title ASC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}

$where = ['products.is_active = 1'];
$params = [];
$types = '';
if ($search !== '') {
    $where[] = '(products.title LIKE ? OR products.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
    $types .= 'ss';
}
if ($categoryId > 0) {
    $where[] = 'products.category_id = ?';
    $params[] = $categoryId;
    $types .= 'i';
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM products $whereSql");
if ($params) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$totalProducts = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'];
mysqli_stmt_close($countStmt);

$totalPages = max(1, (int) ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = mysqli_prepare(
    $conn,
    "SELECT products.*, categories.name AS category_name
     FROM products
     JOIN categories ON categories.id = products.category_id
     $whereSql
     ORDER BY {$sortOptions[$sort]}
     LIMIT ? OFFSET ?"
);
$listParams = array_merge($params, [$perPage, $offset]);
mysqli_stmt_bind_param($stmt, $types . 'ii', ...$listParams);
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$categoriesResult = mysqli_query($conn, 'SELECT id, name FROM categories ORDER BY name ASC');
$categories = mysqli_fetch_all($categoriesResult, MYSQLI_ASSOC);

$windowSize = 4;
$startPage = max(1, min($page - 1, $totalPages - $windowSize + 1));
$endPage = min($totalPages, $startPage + $windowSize - 1);
$startPage = max(1, $endPage - $windowSize + 1);
$query = array_filter([
    'q' => $search,
    'category' => $categoryId ?: null,
    'sort' => $sort !== 'newest' ? $sort : null,
]);

include 'inc/header.php';
?>

<section id="page-header">
    <h2>Super value deals</h2>
    <p>Save more with coupons &amp; up to 70% off!</p>
</section>

<section id="product1" class="section-p1">
    <h2>Shop Products</h2>
    <p><?= $totalProducts ?> product(s) found</p>
    <?php include 'inc/errors.php'; ?>
    <?php include 'inc/success.php'; ?>

    <form method="GET" class="row" style="margin-bottom:30px;gap:10px;">
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Search products"
                   value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="category" class="form-control">
                <option value="0">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-control">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Title A-Z</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="normal">Filter</button>
            <a href="shop.php">Reset</a>
        </div>
    </form>

    <div class="pro-container">
    <?php if (mysqli_num_rows($products) > 0): ?>
        <?php while ($product = mysqli_fetch_assoc($products)): ?>
        <div class="pro">
            <a href="product.php?id=<?= (int) $product['id'] ?>">
                <img src="admin/upload/products/<?= e(basename($product['image'])) ?>" alt="<?= e($product['title']) ?>">
            </a>
            <div class="des">
                <span><?= e($product['category_name']) ?></span>
                <h5><?= e($product['title']) ?></h5>
                <p><?= (int) $product['quantity'] > 0 ? 'In stock: ' . (int) $product['quantity'] : 'Out of stock' ?></p>
                <h4><?= number_format((float) $product['price'], 2) ?> EGP</h4>
                <a href="product.php?id=<?= (int) $product['id'] ?>" class="cart" aria-label="View product">
                    <i class="fas fa-eye"></i>
                </a>
                <?php if ((int) $product['quantity'] > 0): ?>
                    <form action="handle/handleAddToCart.php" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="normal">Add to Cart</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <h3>No products found</h3>
    <?php endif; ?>
    </div>
</section>

<section id="pagenation" class="section-p1">
    <?php if ($page > 1): ?>
        <a href="shop.php?<?= http_build_query(array_merge($query, ['page' => $page - 1])) ?>" aria-label="Previous page">
            <i class="fas fa-long-arrow-alt-left"></i>
        </a>
    <?php endif; ?>
    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
        <a href="shop.php?<?= http_build_query(array_merge($query, ['page' => $i])) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
        <a href="shop.php?<?= http_build_query(array_merge($query, ['page' => $page + 1])) ?>" aria-label="Next page">
            <i class="fas fa-long-arrow-alt-right"></i>
        </a>
    <?php endif; ?>
</section>

<?php include 'inc/newsletter.php'; ?>
<?php include 'inc/footer.php'; ?>
