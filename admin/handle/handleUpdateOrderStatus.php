<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../view/orders.php');
    exit;
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$newStatus = (string) ($_POST['status'] ?? '');
$allowedStatuses = ['pending', 'confirmed', 'cancelled'];

if (!verifyCsrfToken() || $orderId === false || $orderId === null || $orderId <= 0
    || !in_array($newStatus, $allowedStatuses, true)) {
    $_SESSION['errors'] = ['Invalid order status request'];
    header('location:../view/orders.php');
    exit;
}

try {
    mysqli_begin_transaction($conn);

    $stmt = mysqli_prepare($conn, 'SELECT * FROM orders WHERE id = ? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$order) {
        throw new RuntimeException('Order not found');
    }

    $oldStatus = $order['status'];
    if ($oldStatus === $newStatus) {
        mysqli_commit($conn);
        $_SESSION['success'] = ['Order status is already ' . $newStatus];
        header('location:../view/orderDetails.php?id=' . $orderId);
        exit;
    }

    $itemStmt = mysqli_prepare(
        $conn,
        'SELECT product_id, product_title, quantity
         FROM order_items
         WHERE order_id = ?
         ORDER BY product_id ASC'
    );
    mysqli_stmt_bind_param($itemStmt, 'i', $orderId);
    mysqli_stmt_execute($itemStmt);
    $items = mysqli_fetch_all(mysqli_stmt_get_result($itemStmt), MYSQLI_ASSOC);
    mysqli_stmt_close($itemStmt);

    if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
        // Return every ordered unit to stock and release the coupon use.
        $stockStmt = mysqli_prepare(
            $conn,
            'UPDATE products SET quantity = quantity + ? WHERE id = ?'
        );
        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $productId = (int) $item['product_id'];
            mysqli_stmt_bind_param($stockStmt, 'ii', $quantity, $productId);
            mysqli_stmt_execute($stockStmt);
        }
        mysqli_stmt_close($stockStmt);

        if (!empty($order['coupon_code'])) {
            $couponStmt = mysqli_prepare(
                $conn,
                'UPDATE coupons
                 SET used_count = GREATEST(used_count - 1, 0)
                 WHERE code = ?'
            );
            mysqli_stmt_bind_param($couponStmt, 's', $order['coupon_code']);
            mysqli_stmt_execute($couponStmt);
            mysqli_stmt_close($couponStmt);
        }
    }

    if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
        // Reopening a cancelled order deducts stock again, but only if
        // every product still has enough available quantity.
        $productStmt = mysqli_prepare(
            $conn,
            'SELECT title, quantity FROM products WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            mysqli_stmt_bind_param($productStmt, 'i', $productId);
            mysqli_stmt_execute($productStmt);
            $product = mysqli_fetch_assoc(mysqli_stmt_get_result($productStmt));
            if (!$product || (int) $product['quantity'] < (int) $item['quantity']) {
                throw new RuntimeException(
                    'Not enough stock to reopen this order for ' . $item['product_title']
                );
            }
        }
        mysqli_stmt_close($productStmt);

        $stockStmt = mysqli_prepare(
            $conn,
            'UPDATE products
             SET quantity = quantity - ?
             WHERE id = ? AND quantity >= ?'
        );
        foreach ($items as $item) {
            $quantity = (int) $item['quantity'];
            $productId = (int) $item['product_id'];
            mysqli_stmt_bind_param($stockStmt, 'iii', $quantity, $productId, $quantity);
            mysqli_stmt_execute($stockStmt);
            if (mysqli_stmt_affected_rows($stockStmt) !== 1) {
                throw new RuntimeException('Product stock changed, please try again');
            }
        }
        mysqli_stmt_close($stockStmt);

        if (!empty($order['coupon_code'])) {
            $couponStmt = mysqli_prepare(
                $conn,
                'UPDATE coupons
                 SET used_count = used_count + 1
                 WHERE code = ?
                   AND is_active = 1
                   AND (usage_limit IS NULL OR used_count < usage_limit)'
            );
            mysqli_stmt_bind_param($couponStmt, 's', $order['coupon_code']);
            mysqli_stmt_execute($couponStmt);
            if (mysqli_stmt_affected_rows($couponStmt) !== 1) {
                throw new RuntimeException('Coupon usage limit has been reached');
            }
            mysqli_stmt_close($couponStmt);
        }
    }

    $updateStmt = mysqli_prepare($conn, 'UPDATE orders SET status = ? WHERE id = ?');
    mysqli_stmt_bind_param($updateStmt, 'si', $newStatus, $orderId);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    mysqli_commit($conn);
    $_SESSION['success'] = ['Order #' . $orderId . ' status updated to ' . $newStatus];
} catch (Throwable $e) {
    mysqli_rollback($conn);
    $_SESSION['errors'] = [
        $e instanceof RuntimeException ? $e->getMessage() : 'Could not update order status'
    ];
}

header('location:../view/orderDetails.php?id=' . $orderId);
exit;
