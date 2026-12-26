<div class="main-panel">
    <div class="content-wrapper">
        <?php include '../../inc/errors.php'; ?>
        <?php include '../../inc/success.php'; ?>
        <div class="row">
            <?php
            $cards = [
                ['Total Orders', (int) $stats['total_orders'], 'orders.php'],
                ['Pending Orders', (int) $stats['pending_orders'], 'orders.php?status=pending'],
                ['Revenue', number_format((float) $stats['revenue'], 2) . ' EGP', 'orders.php'],
                ['Active Products', (int) $stats['active_products'], 'products.php?status=active'],
                ['Low Stock', (int) $stats['low_stock_products'], 'products.php?status=low_stock'],
                ['Customers', (int) $stats['customers'], 'orders.php'],
                ['Unread Messages', (int) $stats['unread_messages'], 'inbox.php'],
                ['Subscribers', (int) $stats['subscribers'], 'inbox.php'],
            ];
            foreach ($cards as [$label, $value, $href]):
            ?>
                <div class="col-md-3 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <p class="mb-1"><?= e($label) ?></p>
                        <h3><?= e($value) ?></h3>
                        <a href="<?= e($href) ?>">View</a>
                    </div></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row">
            <div class="col-md-7 grid-margin stretch-card">
                <div class="card"><div class="card-body">
                    <h3 class="card-title">Recent Orders</h3>
                    <div class="table-responsive"><table class="table table-striped">
                        <thead><tr><th>ID</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php if (mysqli_num_rows($recentOrders) > 0): while ($order = mysqli_fetch_assoc($recentOrders)): ?>
                            <tr>
                                <td><a href="orderDetails.php?id=<?= (int) $order['id'] ?>">#<?= (int) $order['id'] ?></a></td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= number_format((float) $order['total'], 2) ?> EGP</td>
                                <td><?= e(ucfirst($order['status'])) ?></td>
                                <td><?= e($order['created_at']) ?></td>
                            </tr>
                        <?php endwhile; else: ?><tr><td colspan="5">No orders yet</td></tr><?php endif; ?>
                        </tbody>
                    </table></div>
                </div></div>
            </div>
            <div class="col-md-5 grid-margin stretch-card">
                <div class="card"><div class="card-body">
                    <h3 class="card-title">Low Stock Products</h3>
                    <ul class="list-group">
                    <?php if (mysqli_num_rows($lowStock) > 0): while ($product = mysqli_fetch_assoc($lowStock)): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="editProduct.php?id=<?= (int) $product['id'] ?>"><?= e($product['title']) ?></a>
                            <span class="badge badge-warning"><?= (int) $product['quantity'] ?></span>
                        </li>
                    <?php endwhile; else: ?><li class="list-group-item">No low-stock products</li><?php endif; ?>
                    </ul>
                </div></div>
            </div>
        </div>
    </div>
