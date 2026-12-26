<?php
require_once dirname(__DIR__) . '/helpers/session.php';
startSecureSession();
require_once dirname(__DIR__) . '/helpers/security.php';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$cartCount = 0;
foreach (($_SESSION['cart'] ?? []) as $cartItem) {
    $cartCount += (int) ($cartItem['cart_quantity'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Start Links -->
    <link rel="stylesheet" href="css/splide.min.css">
    <link rel="stylesheet" href="css/splide-core.min.css">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="css/bootstrap.min.css">

    <!--Start Home Style -->
    <link rel="stylesheet" href="css/index_style.css">
    <!-- End Home Style -->

    <!-- Start Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:ital,wght@1,400&display=swap" rel="stylesheet">
    <!-- End Google Fonts -->

    <!-- End Links -->

    <title>Haga Helwa</title>


    <style>

    
    </style>
</head>

<body>

    <!-- Start header -->

    <section id="header">

        <a href="index.php">
            <img src="img/logo.png" alt="homeLogo">
        </a>
        <div>
            <ul id="navbar">
                <li class="link">
                    <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                </li>
                <li class="link">
                    <a class="<?= $currentPage === 'shop.php' ? 'active' : '' ?>" href="shop.php">Shop</a>
                </li>
                <li class="link">
                    <a class="<?= $currentPage === 'blog.php' ? 'active' : '' ?>" href="blog.php">Blog</a>
                </li>
                <li class="link">
                    <a class="<?= $currentPage === 'about.php' ? 'active' : '' ?>" href="about.php">About</a>
                </li>
                <li class="link">
                    <a class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>" href="contact.php">Contact</a>
                </li>
                <?php if (isset($_SESSION['logged_user'])): ?>
                    <li class="link">
                        <a class="<?= in_array($currentPage, ['myOrders.php', 'myOrderDetails.php'], true) ? 'active' : '' ?>" href="myOrders.php">My Orders</a>
                    </li>
                    <li class="link">
                        <form action="handle/handleLogout.php" method="POST" style="display:inline;">
                            <?= csrfField() ?>
                            <button type="submit" style="background:none;border:0;color:inherit;font:inherit;cursor:pointer;padding:0;">Logout</button>
                        </form>
                    </li>
                <?php else : ?>
                    <li class="link">
                        <a href="signup.php">signup</a>
                    </li>
                    <li class="link">
                        <a href="login.php">login</a>
                    </li>
                <?php endif ?>

                <li class="link">
                    <a id="lg-cart" href="cart.php">
                        <i class="fas fa-shopping-cart"></i><?php if ($cartCount > 0): ?> (<?= $cartCount ?>)<?php endif; ?>
                    </a>
                </li>
                <a href="#" id="close"><i class="fas fa-times"></i></a>
            </ul>
        </div>
        <div id="mobile">
            <a href="cart.php">
                <i class="fas fa-shopping-cart"></i>
            </a>
            <a href="#" id="bar"> <i class="fas fa-outdent"></i> </a>
        </div>
    </section>

    <!-- End header -->