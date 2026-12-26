<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';

$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$allowedStatuses = ['pending', 'confirmed', 'cancelled'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if ($page === false || $page === null || $page < 1) {
    $page = 1;
}
$perPage = 10;

$where = [];
$params = [];
$types = '';

if ($status !== '') {
    $where[] = 'o.status = ?';
    $params[] = $status;
    $types .= 's';
}

if ($search !== '') {
    $where[] = '(CAST(o.id AS CHAR) LIKE ?
        OR o.customer_name LIKE ?
        OR o.customer_email LIKE ?
        OR o.customer_phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM orders o $whereSql");
if ($params) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$totalOrders = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'];
mysqli_stmt_close($countStmt);

$totalPages = max(1, (int) ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT o.*,
               COUNT(oi.id) AS items_count,
               COALESCE(SUM(oi.quantity), 0) AS units_count
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        $whereSql
        GROUP BY o.id
        ORDER BY o.id DESC
        LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
$listParams = array_merge($params, [$perPage, $offset]);
mysqli_stmt_bind_param($stmt, $types . 'ii', ...$listParams);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

$statsResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_orders,
            SUM(status = 'pending') AS pending_orders,
            SUM(status = 'confirmed') AS confirmed_orders,
            SUM(status = 'cancelled') AS cancelled_orders,
            COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END), 0) AS revenue
     FROM orders"
);
$stats = mysqli_fetch_assoc($statsResult);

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
            <div class="row">
                <div class="col-md-3 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <p class="mb-1">Total Orders</p>
                        <h3><?= (int) $stats['total_orders'] ?></h3>
                    </div></div>
                </div>
                <div class="col-md-3 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <p class="mb-1">Pending</p>
                        <h3><?= (int) ($stats['pending_orders'] ?? 0) ?></h3>
                    </div></div>
                </div>
                <div class="col-md-3 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <p class="mb-1">Confirmed</p>
                        <h3><?= (int) ($stats['confirmed_orders'] ?? 0) ?></h3>
                    </div></div>
                </div>
                <div class="col-md-3 grid-margin stretch-card">
                    <div class="card"><div class="card-body">
                        <p class="mb-1">Revenue (not cancelled)</p>
                        <h3><?= number_format((float) $stats['revenue'], 2) ?> EGP</h3>
                    </div></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3 class="card-title">Orders Management</h3>
                    <?php include '../../inc/errors.php'; ?>
                    <?php include '../../inc/success.php'; ?>

                    <form method="GET" class="row mb-4">
                        <div class="col-md-6">
                            <input type="text" name="q" class="form-control"
                                   placeholder="Search by order ID, customer, email or phone"
                                   value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-control">
                                <option value="">All statuses</option>
                                <?php foreach ($allowedStatuses as $option): ?>
                                    <option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>>
                                        <?= ucfirst($option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">Search</button>
                            <a href="orders.php" class="btn btn-secondary">Reset</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Phone</th>
                                    <th>Items</th>
                                    <th>Payment</th>
                                    <th>Coupon</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (mysqli_num_rows($orders) > 0): ?>
                                <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                                    <tr>
                                        <td>#<?= (int) $order['id'] ?></td>
                                        <td><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?><br>
                                            <small><?= htmlspecialchars($order['customer_email'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($order['customer_phone'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) $order['items_count'] ?> (<?= (int) $order['units_count'] ?> units)</td>
                                        <td><?= htmlspecialchars(str_replace('_', ' ', $order['payment_method']), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($order['coupon_code'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= number_format((float) $order['total'], 2) ?> EGP</td>
                                        <td>
                                            <span class="badge <?= $statusClasses[$order['status']] ?>">
                                                <?= ucfirst($order['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="orderDetails.php?id=<?= (int) $order['id'] ?>"
                                               class="btn btn-primary btn-sm">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="10" class="text-center">No orders found</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <?php
                        $query = array_filter(['q' => $search, 'status' => $status]);
                        $windowSize = 4;
                        $startPage = max(1, min($page - 1, $totalPages - $windowSize + 1));
                        $endPage = min($totalPages, $startPage + $windowSize - 1);
                        $startPage = max(1, $endPage - $windowSize + 1);
                        ?>
                        <nav class="mt-4">
                            <ul class="pagination">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="orders.php?<?= http_build_query(array_merge($query, ['page' => $page - 1])) ?>">&laquo;</a>
                                    </li>
                                <?php endif; ?>
                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="orders.php?<?= http_build_query(array_merge($query, ['page' => $i])) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="orders.php?<?= http_build_query(array_merge($query, ['page' => $page + 1])) ?>">&raquo;</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
