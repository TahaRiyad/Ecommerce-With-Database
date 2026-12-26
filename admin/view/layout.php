<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$stats = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
        (SELECT COUNT(*) FROM orders) AS total_orders,
        (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS pending_orders,
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled') AS revenue,
        (SELECT COUNT(*) FROM products WHERE is_active = 1) AS active_products,
        (SELECT COUNT(*) FROM products WHERE quantity <= 5) AS low_stock_products,
        (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
        (SELECT COUNT(*) FROM contact_messages WHERE is_read = 0) AS unread_messages,
        (SELECT COUNT(*) FROM newsletter_subscribers WHERE is_active = 1) AS subscribers"
));
$recentOrders = mysqli_query($conn, 'SELECT id, customer_name, total, status, created_at FROM orders ORDER BY id DESC LIMIT 5');
$lowStock = mysqli_query($conn, 'SELECT id, title, quantity FROM products WHERE quantity <= 5 ORDER BY quantity ASC, id ASC LIMIT 5');

include 'header.php';
include 'sidebar.php';
include 'navbar.php';
include 'body.php';
include 'footer.php';
