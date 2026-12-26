<?php
require_once 'config/db.php';
require_once 'helpers/security.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    http_response_code(404);
    include 'inc/header.php';
    echo '<section class="section-p1"><h2>Product not found</h2><p><a href="shop.php">Back to shop</a></p></section>';
    include 'inc/footer.php';
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT products.*, categories.name AS category_name
     FROM products
     JOIN categories ON categories.id = products.category_id
     WHERE products.id = ? AND products.is_active = 1
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    http_response_code(404);
    include 'inc/header.php';
    echo '<section class="section-p1"><h2>Product not found</h2><p><a href="shop.php">Back to shop</a></p></section>';
    include 'inc/footer.php';
    exit;
}

include 'inc/header.php';
?>
<section id="prodeteails" class="section-p1">
    <div class="single-pro-img">
        <img src="admin/upload/products/<?= e(basename($product['image'])) ?>" width="100%" id="mainImg" alt="<?= e($product['title']) ?>">
    </div>
    <div class="single-pro-details">
        <h6>Home / <?= e($product['category_name']) ?></h6>
        <h4><?= e($product['title']) ?></h4>
        <h2><?= number_format((float) $product['price'], 2) ?> EGP</h2>
        <p>Available Qty: <?= (int) $product['quantity'] ?></p>
        <?php include 'inc/errors.php'; ?>
        <?php include 'inc/success.php'; ?>

        <?php if ((int) $product['quantity'] > 0): ?>
            <form action="handle/handleAddToCart.php" method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                <input type="number" name="quantity" value="1" min="1" max="<?= (int) $product['quantity'] ?>" required>
                <button type="submit" class="normal">Add To Cart</button>
            </form>
        <?php else: ?>
            <p><strong>Out of Stock</strong></p>
        <?php endif; ?>

        <h4>Product Details</h4>
        <span><?= nl2br(e($product['description'])) ?></span>
    </div>
</section>
<?php include 'inc/footer.php'; ?>
