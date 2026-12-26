<?php
require_once __DIR__ . '/../helpers/session.php';
startSecureSession();
require_once '../config/db.php';
require_once '../helpers/security.php';
require_once '../helpers/coupon.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../cart.php');
    exit;
}

if (!verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid form token, please try again'];
    header('location:../cart.php');
    exit;
}

if (isset($_POST['remove_coupon'])) {
    unset($_SESSION['coupon_code']);
    $_SESSION['success'] = ['Coupon removed'];
    header('location:../cart.php');
    exit;
}

$code = normalizeCouponCode((string) ($_POST['coupon'] ?? ''));
if ($code === '') {
    $_SESSION['errors'] = ['Enter a coupon code'];
    header('location:../cart.php');
    exit;
}

$subtotal = 0.0;
foreach (($_SESSION['cart'] ?? []) as $item) {
    $subtotal += (float) $item['price'] * (int) $item['cart_quantity'];
}

$coupon = findActiveCoupon($conn, $code);
if (!$coupon) {
    unset($_SESSION['coupon_code']);
    $_SESSION['errors'] = ['Coupon is invalid or expired'];
    header('location:../cart.php');
    exit;
}

if ($subtotal < (float) $coupon['min_subtotal']) {
    $_SESSION['errors'] = [
        'Coupon requires a minimum subtotal of '
        . number_format((float) $coupon['min_subtotal'], 2) . ' EGP'
    ];
    header('location:../cart.php');
    exit;
}

$_SESSION['coupon_code'] = $coupon['code'];
$_SESSION['success'] = ['Coupon applied successfully'];
header('location:../cart.php');
exit;
