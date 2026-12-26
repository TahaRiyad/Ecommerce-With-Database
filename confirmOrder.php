<?php
require_once __DIR__ . '/helpers/session.php';
startSecureSession();
require_once 'config/db.php';
require_once 'helpers/security.php';
require_once 'helpers/coupon.php';

if (empty($_SESSION['cart'])) {
    header('location:shop.php');
    exit;
}

if (empty($_SESSION['logged_user']['id'])) {
    $_SESSION['after_login_redirect'] = '../confirmOrder.php';
    $_SESSION['errors'] = ['Please login before checkout'];
    header('location:login.php');
    exit;
}

$userId = (int) $_SESSION['logged_user']['id'];
$errors = [];

// Prefill the form from the logged-in account.
$name = (string) ($_SESSION['logged_user']['username'] ?? '');
$email = (string) ($_SESSION['logged_user']['email'] ?? '');
$address = '';
$city = '';
$postalCode = '';
$phone = '';
$paymentType = 'Cash_on_Delivery';

$stmt = mysqli_prepare($conn, 'SELECT username, email, phone, address FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($user) {
    $name = $user['username'];
    $email = $user['email'];
    $phone = $user['phone'];
    $address = $user['address'];
}

if (isset($_POST['confirm_order'])) {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));
    $postalCode = trim((string) ($_POST['postal_code'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $paymentType = (string) ($_POST['payment_type'] ?? '');

    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid form token, please try again';
    }

    if ($name === '' || $email === '' || $address === '' || $city === '' || $postalCode === '' || $phone === '') {
        $errors[] = 'All fields are required';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (mb_strlen($name) > 100 || mb_strlen($email) > 190 || mb_strlen($phone) > 20
        || mb_strlen($city) > 100 || mb_strlen($postalCode) > 20) {
        $errors[] = 'One or more fields are too long';
    }

    if (!in_array($paymentType, ['Cash_on_Delivery', 'Credit_Card', 'Fawry'], true)) {
        $errors[] = 'Invalid payment type';
    }

    if (empty($errors)) {
        try {
            mysqli_begin_transaction($conn);

            $cart = $_SESSION['cart'];
            ksort($cart, SORT_NUMERIC);
            $orderItems = [];
            $subtotal = 0.0;

            $productStmt = mysqli_prepare(
                $conn,
                'SELECT id, title, price, quantity, is_active
                 FROM products
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE'
            );

            foreach ($cart as $productId => $item) {
                $productId = (int) $productId;
                $quantity = filter_var($item['cart_quantity'] ?? null, FILTER_VALIDATE_INT);

                if ($productId <= 0 || $quantity === false || $quantity <= 0) {
                    throw new RuntimeException('Invalid cart item');
                }

                mysqli_stmt_bind_param($productStmt, 'i', $productId);
                mysqli_stmt_execute($productStmt);
                $product = mysqli_fetch_assoc(mysqli_stmt_get_result($productStmt));

                if (!$product || !(int) $product['is_active']) {
                    throw new RuntimeException('A product in your cart is no longer available');
                }

                if ((int) $product['quantity'] < $quantity) {
                    throw new RuntimeException(
                        'Only ' . (int) $product['quantity'] . ' item(s) available for ' . $product['title']
                    );
                }

                $unitPrice = (float) $product['price'];
                $subtotal += $unitPrice * $quantity;
                $orderItems[] = [
                    'product_id' => $productId,
                    'title' => $product['title'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ];
            }
            mysqli_stmt_close($productStmt);

            $subtotal = round($subtotal, 2);
            $discount = 0.0;
            $coupon = null;
            $couponCode = normalizeCouponCode((string) ($_SESSION['coupon_code'] ?? ''));

            if ($couponCode !== '') {
                $coupon = findActiveCoupon($conn, $couponCode, true);
                if (!$coupon) {
                    throw new RuntimeException('Coupon is invalid or expired');
                }
                if ($subtotal < (float) $coupon['min_subtotal']) {
                    throw new RuntimeException(
                        'Coupon requires a minimum subtotal of '
                        . number_format((float) $coupon['min_subtotal'], 2) . ' EGP'
                    );
                }
                $discount = calculateCouponDiscount($coupon, $subtotal);
            }

            $total = round($subtotal - $discount, 2);
            $status = 'pending';
            $storedCouponCode = $coupon['code'] ?? null;

            $orderStmt = mysqli_prepare(
                $conn,
                'INSERT INTO orders
                    (user_id, customer_name, customer_email, customer_phone,
                     shipping_address, city, postal_code, payment_method,
                     status, subtotal, discount, coupon_code, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param(
                $orderStmt,
                'issssssssddsd',
                $userId,
                $name,
                $email,
                $phone,
                $address,
                $city,
                $postalCode,
                $paymentType,
                $status,
                $subtotal,
                $discount,
                $storedCouponCode,
                $total
            );
            mysqli_stmt_execute($orderStmt);
            $orderId = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($orderStmt);

            $itemStmt = mysqli_prepare(
                $conn,
                'INSERT INTO order_items
                    (order_id, product_id, product_title, quantity, unit_price)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stockStmt = mysqli_prepare(
                $conn,
                'UPDATE products
                 SET quantity = quantity - ?
                 WHERE id = ? AND quantity >= ?'
            );

            foreach ($orderItems as $item) {
                mysqli_stmt_bind_param(
                    $itemStmt,
                    'iisid',
                    $orderId,
                    $item['product_id'],
                    $item['title'],
                    $item['quantity'],
                    $item['unit_price']
                );
                mysqli_stmt_execute($itemStmt);

                mysqli_stmt_bind_param(
                    $stockStmt,
                    'iii',
                    $item['quantity'],
                    $item['product_id'],
                    $item['quantity']
                );
                mysqli_stmt_execute($stockStmt);

                if (mysqli_stmt_affected_rows($stockStmt) !== 1) {
                    throw new RuntimeException('Product stock changed, please review your cart');
                }
            }
            mysqli_stmt_close($itemStmt);
            mysqli_stmt_close($stockStmt);

            if ($coupon) {
                $couponStmt = mysqli_prepare(
                    $conn,
                    'UPDATE coupons
                     SET used_count = used_count + 1
                     WHERE id = ?
                       AND (usage_limit IS NULL OR used_count < usage_limit)'
                );
                $couponId = (int) $coupon['id'];
                mysqli_stmt_bind_param($couponStmt, 'i', $couponId);
                mysqli_stmt_execute($couponStmt);
                if (mysqli_stmt_affected_rows($couponStmt) !== 1) {
                    throw new RuntimeException('Coupon usage limit has been reached');
                }
                mysqli_stmt_close($couponStmt);
            }

            mysqli_commit($conn);

            unset($_SESSION['cart'], $_SESSION['coupon_code']);
            $_SESSION['success'] = ['Order #' . $orderId . ' confirmed successfully'];
            header('location:shop.php');
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Could not place your order, please try again';
        }
    }
}

// Current totals for display. Final prices and discount are recalculated
// from the database inside the checkout transaction above.
$displaySubtotal = 0.0;
foreach ($_SESSION['cart'] as $item) {
    $displaySubtotal += (float) $item['price'] * (int) $item['cart_quantity'];
}
$couponResult = couponDiscountForSubtotal($conn, $displaySubtotal);
$displayDiscount = $couponResult['discount'];
$displayTotal = round($displaySubtotal - $displayDiscount, 2);
if ($couponResult['error']) {
    $errors[] = $couponResult['error'];
}

include 'inc/header.php';
?>

<?php include 'inc/errors.php'; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section id="cart-add" class="section-p1">
    <div id="coupon">
        <h3>Coupon</h3>
        <?php if (!empty($_SESSION['coupon_code'])): ?>
            <p>
                Applied coupon:
                <strong><?= htmlspecialchars($_SESSION['coupon_code'], ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
            <form action="handle/handleApplyCoupon.php" method="POST">
                <?= csrfField() ?>
                <button class="normal" type="submit" name="remove_coupon">Remove Coupon</button>
            </form>
        <?php else: ?>
            <form action="handle/handleApplyCoupon.php" method="POST">
                <?= csrfField() ?>
                <input type="text" name="coupon" placeholder="Enter coupon code">
                <button class="normal" type="submit">Apply</button>
            </form>
        <?php endif; ?>

        <h3 style="margin-top: 30px;">Order Summary</h3>
        <table>
            <tr>
                <td>Subtotal</td>
                <td><?= number_format($displaySubtotal, 2) ?> EGP</td>
            </tr>
            <tr>
                <td>Discount</td>
                <td>-<?= number_format($displayDiscount, 2) ?> EGP</td>
            </tr>
            <tr>
                <td><strong>Total</strong></td>
                <td><strong><?= number_format($displayTotal, 2) ?> EGP</strong></td>
            </tr>
        </table>
    </div>

    <div id="subTotal">
        <h3>Confirm Order</h3>
        <form class="col-4" action="confirmOrder.php" method="POST">
            <?= csrfField() ?>

            <label>Name</label>
            <input type="text" name="name" required
                   value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">

            <label>Email</label>
            <input type="email" name="email" required
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">

            <label>Address</label>
            <input type="text" name="address" required
                   value="<?= htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?>">

            <label>City</label>
            <input type="text" name="city" required
                   value="<?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?>">

            <label>Postal Code</label>
            <input type="text" name="postal_code" required
                   value="<?= htmlspecialchars($postalCode, ENT_QUOTES, 'UTF-8') ?>">

            <label>Phone</label>
            <input type="text" name="phone" required
                   value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">

            <label>Payment Type</label>
            <select name="payment_type">
                <option value="Cash_on_Delivery" <?= $paymentType === 'Cash_on_Delivery' ? 'selected' : '' ?>>
                    Cash on Delivery
                </option>
                <option value="Credit_Card" <?= $paymentType === 'Credit_Card' ? 'selected' : '' ?>>
                    Credit Card
                </option>
                <option value="Fawry" <?= $paymentType === 'Fawry' ? 'selected' : '' ?>>
                    Fawry
                </option>
            </select>

            <button class="normal" type="submit" name="confirm_order">
                Proceed To Checkout
            </button>
        </form>
    </div>
</section>

<?php include 'inc/footer.php'; ?>
