
<?php
require_once 'config/db.php';
require_once 'helpers/security.php';
$latestResult = mysqli_query($conn, 'SELECT products.*, categories.name AS category_name FROM products JOIN categories ON categories.id = products.category_id WHERE products.is_active = 1 ORDER BY products.id DESC LIMIT 8');
$latestProducts = mysqli_fetch_all($latestResult, MYSQLI_ASSOC);
include 'inc/header.php';
?>
    <!-- Start Hero -->

    <section id="hero">

        <h4>Trade-in-offer</h4>
        <h2>Super value deals</h2>
        <h1>On all products</h1>
        <p>Save more woth coupons & up to 70% off!</p>
        <a href="shop.php"><button type="button">Shop Now!</button></a>

    </section>

    <!-- End Hero -->

    <!-- start Feature-->
    <section id="feature" class="section-p1">
        <div class="fe-1">
            <img src="img/features/f1.png" alt="">
            <h6>Free Shipping</h6>
        </div>
        <div class="fe-1">
            <img src="img/features/f2.png" alt="">
            <h6>Online Order</h6>
        </div>
        <div class="fe-1">
            <img src="img/features/f3.png" alt="">
            <h6>Save Money</h6>
        </div>
        <div class="fe-1">
            <img src="img/features/f4.png" alt="">
            <h6>Promitions</h6>
        </div>
        <div class="fe-1">
            <img src="img/features/f5.png" alt="">
            <h6>Happy Sell</h6>
        </div>
        <div class="fe-1">
            <img src="img/features/f6.png" alt="">
            <h6>F7/24 Support</h6>
        </div>
    </section>
    <!-- End Feature-->

    <section id="product1" class="section-p1">
        <h2>Latest Products</h2>
        <p>Real products from our store</p>
        <?php include 'inc/errors.php'; ?>
        <?php include 'inc/success.php'; ?>
        <div class="pro-container">
            <?php foreach ($latestProducts as $product): ?>
                <div class="pro">
                    <a href="product.php?id=<?= (int) $product['id'] ?>">
                        <img src="admin/upload/products/<?= e(basename($product['image'])) ?>" alt="<?= e($product['title']) ?>">
                    </a>
                    <div class="des">
                        <span><?= e($product['category_name']) ?></span>
                        <h5><?= e($product['title']) ?></h5>
                        <p><?= (int) $product['quantity'] > 0 ? 'In stock: ' . (int) $product['quantity'] : 'Out of stock' ?></p>
                        <h4><?= number_format((float) $product['price'], 2) ?> EGP</h4>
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
            <?php endforeach; ?>
            <?php if (!$latestProducts): ?><p>No products available yet.</p><?php endif; ?>
        </div>
    </section>
    <!-- Start bannar -->
    <section id="bannar" class="section-m1">
        <h4>Repair Service</h4>
        <h2>Up to <span>70% Off</span> - All t-Shirts & Accessories</h2>
        <a href="shop.php"><button type="button" class="normal">Explore More</button></a>
    </section>
    <!-- End bannar -->
<section id="sm-bannar" class="section-p1">
        <div class="bannar-box">
            <h4>Crazy Deals</h4>
            <h2>buy 1 get 1 Free</h2>
            <span>The best classic dress is on sale from cara</span>
            <a href="shop.php"><button type="button" class="white">Learn More</button></a>
        </div>
        <div class="bannar-box bannar-box2">
            <h4>Spring/Summer</h4>
            <h2>buy 1 get 1 Free</h2>
            <span>The best classic dress is on sale from cara</span>
            <a href="shop.php"><button type="button" class="white">Learn More</button></a>
        </div>

    </section>

    <section id="bannar3" class="section-p1">
        <div class="bannar-box">
            <h2>SEASONAL SALE</h2>
            <h3>Winter Collection - 50% off</h3>
        </div>
        <div class="bannar-box bannar-box2">
            <h2>SEASONAL SALE</h2>
            <h3>Winter Collection - 50% off</h3>
        </div>
        <div class="bannar-box bannar-box3">
            <h2>SEASONAL SALE</h2>
            <h3>Winter Collection - 50% off</h3>
        </div>
    </section>
<?php include 'inc/newsletter.php'; ?>
<?php include 'inc/footer.php' ?>