<?php
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminName = $_SESSION['logged_admin']['username'] ?? 'Admin';
$navItems = [
    ['layout.php', 'Dashboard', 'mdi-view-dashboard'],
    ['orders.php', 'Orders', 'mdi-cart'],
    ['coupons.php', 'Coupons', 'mdi-ticket-percent'],
    ['products.php', 'Products', 'mdi-package-variant'],
    ['addProduct.php', 'Add Product', 'mdi-plus-box'],
    ['listCategory.php', 'Categories', 'mdi-format-list-bulleted'],
    ['addCategory.php', 'Add Category', 'mdi-plus'],
    ['inbox.php', 'Inbox', 'mdi-email'],
];
?>
<div class="container-scroller">
    <nav class="sidebar sidebar-offcanvas" id="sidebar">
        <div class="sidebar-brand-wrapper d-none d-lg-flex align-items-center justify-content-center fixed-top">
            <a class="sidebar-brand brand-logo" href="layout.php" style="color:#fff;font-weight:700;">Ecommerce Admin</a>
        </div>
        <ul class="nav">
            <li class="nav-item profile">
                <div class="profile-desc">
                    <div class="profile-name">
                        <h5 class="mb-0 font-weight-normal"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></h5>
                        <span>Administrator</span>
                    </div>
                </div>
            </li>
            <li class="nav-item nav-category"><span class="nav-link">Navigation</span></li>
            <?php foreach ($navItems as [$href, $label, $icon]): ?>
                <li class="nav-item menu-items <?= $currentAdminPage === $href ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= $href ?>">
                        <span class="menu-icon"><i class="mdi <?= $icon ?>"></i></span>
                        <span class="menu-title"><?= $label ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
            <li class="nav-item menu-items">
                <a class="nav-link" href="../../index.php" target="_blank" rel="noopener">
                    <span class="menu-icon"><i class="mdi mdi-store"></i></span>
                    <span class="menu-title">View Store</span>
                </a>
            </li>
        </ul>
    </nav>
