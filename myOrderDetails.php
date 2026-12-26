<?php
require_once __DIR__ . '/helpers/session.php';
startSecureSession();
require_once 'config/db.php';
require_once 'helpers/security.php';

if (empty($_SESSION['logged_user']['id'])) {
    $_SESSION['after_login_redirect'] = '../myOrders.php';
    $_SESSION['errors'] = ['Please login to view your orders'];
    header('location:login.php');
    exit;
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['logged_user']['id'];
if (!$orderId) {
    header('location:myOrders.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'ii', $orderId, $userId);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$order) {
    http_response_code(404);
    include 'inc/header.php';
    echo '<section class="section-p1"><h2>Order not found</h2><p><a href="myOrders.php">Back to my orders</a></p></section>';
    include 'inc/footer.php';
    exit;
}

$itemStmt = mysqli_prepare($conn, 'SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
mysqli_stmt_bind_param($itemStmt, 'i', $orderId);
mysqli_stmt_execute($itemStmt);
$items = mysqli_stmt_get_result($itemStmt);

include 'inc/header.php';
?>
<section class="section-p1">
    <a href="myOrders.php">&larr; Back to My Orders</a>
    <h2>Order #<?= (int) $order['id'] ?> - <?= e(ucfirst($order['status'])) ?></h2>
    <p><strong>Date:</strong> <?= e($order['created_at']) ?></p>
    <p><strong>Delivery:</strong> <?= e($order['shipping_address']) ?>, <?= e($order['city']) ?>, <?= e($order['postal_code']) ?></p>
    <p><strong>Payment:</strong> <?= e(str_replace('_', ' ', $order['payment_method'])) ?></p>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead><tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Line Total</th></tr></thead>
            <tbody>
            <?php while ($item = mysqli_fetch_assoc($items)): ?>
                <tr>
                    <td><?= e($item['product_title']) ?></td>
                    <td><?= (int) $item['quantity'] ?></td>
                    <td><?= number_format((float) $item['unit_price'], 2) ?> EGP</td>
                    <td><?= number_format((float) $item['unit_price'] * (int) $item['quantity'], 2) ?> EGP</td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <p><strong>Subtotal:</strong> <?= number_format((float) $order['subtotal'], 2) ?> EGP</p>
    <p><strong>Discount:</strong> -<?= number_format((float) $order['discount'], 2) ?> EGP <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></p>
    <p><strong>Total:</strong> <?= number_format((float) $order['total'], 2) ?> EGP</p>
</section>
<?php include 'inc/footer.php'; ?>
