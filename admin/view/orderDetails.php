<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($orderId === false || $orderId === null || $orderId <= 0) {
    $_SESSION['errors'] = ['Invalid order ID'];
    header('location:orders.php');
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT o.*, u.username, u.email AS account_email
     FROM orders o
     JOIN users u ON u.id = o.user_id
     WHERE o.id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $orderId);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$order) {
    $_SESSION['errors'] = ['Order not found'];
    header('location:orders.php');
    exit;
}

$itemStmt = mysqli_prepare(
    $conn,
    'SELECT oi.*, p.image, p.quantity AS current_stock
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC'
);
mysqli_stmt_bind_param($itemStmt, 'i', $orderId);
mysqli_stmt_execute($itemStmt);
$items = mysqli_stmt_get_result($itemStmt);

$statusClasses = [
    'pending' => 'badge-warning',
    'confirmed' => 'badge-success',
    'cancelled' => 'badge-danger',
];

include 'header.php';
include 'sidebar.php';
include 'navbar.php';
?>

<div class="container-fluid page-body-wrapper">
    <div class="row w-100 m-0">
        <div class="content-wrapper">
            <a href="orders.php" class="btn btn-secondary mb-3">&larr; Back to Orders</a>
            <?php include '../../inc/errors.php'; ?>
            <?php include '../../inc/success.php'; ?>

            <div class="row">
                <div class="col-md-7 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <h3 class="card-title">
                            Order #<?= (int) $order['id'] ?>
                            <span class="badge <?= $statusClasses[$order['status']] ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </h3>
                        <p><strong>Date:</strong> <?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Account:</strong> <?= htmlspecialchars($order['username'], ENT_QUOTES, 'UTF-8') ?>
                            (<?= htmlspecialchars($order['account_email'], ENT_QUOTES, 'UTF-8') ?>)</p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($order['customer_email'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($order['customer_phone'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Address:</strong>
                            <?= htmlspecialchars($order['shipping_address'], ENT_QUOTES, 'UTF-8') ?>,
                            <?= htmlspecialchars($order['city'], ENT_QUOTES, 'UTF-8') ?>,
                            <?= htmlspecialchars($order['postal_code'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <p><strong>Payment:</strong>
                            <?= htmlspecialchars(str_replace('_', ' ', $order['payment_method']), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div></div>
                </div>

                <div class="col-md-5 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <h3 class="card-title">Totals &amp; Status</h3>
                        <p><strong>Subtotal:</strong> <?= number_format((float) $order['subtotal'], 2) ?> EGP</p>
                        <p><strong>Discount:</strong> -<?= number_format((float) $order['discount'], 2) ?> EGP</p>
                        <p><strong>Coupon:</strong> <?= htmlspecialchars($order['coupon_code'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Total:</strong> <?= number_format((float) $order['total'], 2) ?> EGP</p>

                        <form action="../handle/handleUpdateOrderStatus.php" method="POST"
                              onsubmit="return confirm('Update this order status? Cancelling restores stock; reopening deducts it again.');">
                            <?= csrfField() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <div class="form-group">
                                <label for="status">Order Status</label>
                                <select id="status" name="status" class="form-control">
                                    <?php foreach (['pending', 'confirmed', 'cancelled'] as $option): ?>
                                        <option value="<?= $option ?>" <?= $order['status'] === $option ? 'selected' : '' ?>>
                                            <?= ucfirst($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Status</button>
                        </form>
                    </div></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3 class="card-title">Order Items</h3>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Line Total</th>
                                    <th>Current Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($item = mysqli_fetch_assoc($items)): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($item['image'])): ?>
                                            <img src="../upload/products/<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                                                 width="70" alt="Product">
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($item['product_title'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $item['quantity'] ?></td>
                                    <td><?= number_format((float) $item['unit_price'], 2) ?> EGP</td>
                                    <td><?= number_format((float) $item['unit_price'] * (int) $item['quantity'], 2) ?> EGP</td>
                                    <td><?= $item['current_stock'] === null ? '-' : (int) $item['current_stock'] ?></td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
