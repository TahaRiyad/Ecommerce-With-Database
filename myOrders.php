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

$userId = (int) $_SESSION['logged_user']['id'];
$stmt = mysqli_prepare(
    $conn,
    'SELECT o.*, COUNT(oi.id) AS items_count, COALESCE(SUM(oi.quantity), 0) AS units_count
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = ?
     GROUP BY o.id
     ORDER BY o.id DESC'
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

include 'inc/header.php';
?>
<section class="section-p1">
    <h2>My Orders</h2>
    <?php include 'inc/errors.php'; ?>
    <?php include 'inc/success.php'; ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Payment</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (mysqli_num_rows($orders) > 0): ?>
                <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>
                        <td><?= e($order['created_at']) ?></td>
                        <td><?= (int) $order['items_count'] ?> (<?= (int) $order['units_count'] ?> units)</td>
                        <td><?= e(str_replace('_', ' ', $order['payment_method'])) ?></td>
                        <td><?= number_format((float) $order['total'], 2) ?> EGP</td>
                        <td><?= e(ucfirst($order['status'])) ?></td>
                        <td><a href="myOrderDetails.php?id=<?= (int) $order['id'] ?>">View</a></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">You have no orders yet. <a href="shop.php">Start shopping</a></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include 'inc/footer.php'; ?>
