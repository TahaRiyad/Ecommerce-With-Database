<?php
require_once __DIR__ . '/helpers/session.php';
startSecureSession();
require_once 'config/db.php';
require_once 'helpers/security.php';
require_once 'helpers/coupon.php';

$cart = $_SESSION['cart'] ?? [];

// Refresh cart prices/titles from the database and remove unavailable items.
if (!empty($cart)) {
    $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = mysqli_prepare($conn, "SELECT id, title, price, image, quantity, is_active FROM products WHERE id IN ($placeholders)");
        mysqli_stmt_bind_param($stmt, str_repeat('i', count($ids)), ...$ids);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $products = [];
        while ($product = mysqli_fetch_assoc($result)) {
            $products[(int) $product['id']] = $product;
        }
        mysqli_stmt_close($stmt);

        foreach ($cart as $id => $item) {
            $id = (int) $id;
            if (!isset($products[$id]) || !(int) $products[$id]['is_active']) {
                unset($cart[$id]);
                continue;
            }
            $cart[$id]['title'] = $products[$id]['title'];
            $cart[$id]['price'] = $products[$id]['price'];
            $cart[$id]['image'] = $products[$id]['image'];
            $cart[$id]['cart_quantity'] = max(1, min((int) $item['cart_quantity'], (int) $products[$id]['quantity']));
            if ((int) $products[$id]['quantity'] <= 0) {
                unset($cart[$id]);
            }
        }
        $_SESSION['cart'] = $cart;
    }
}

$subTotal = 0.0;
foreach ($cart as $item) {
    $subTotal += (float) $item['price'] * (int) $item['cart_quantity'];
}
$couponResult = couponDiscountForSubtotal($conn, $subTotal);
$discount = $couponResult['discount'];
$grandTotal = round($subTotal - $discount, 2);
if ($couponResult['error']) {
    $_SESSION['errors'][] = $couponResult['error'];
}

include 'inc/header.php';
?>
<?php include 'inc/errors.php' ?>
<?php include 'inc/success.php' ?>
<section id="cart" class="section-p1">

    <table width="100%">

        <thead>
            <tr>
                <td>Remove</td>
                <td>Image</td>
                <td>Product</td>
                <td>Price</td>
                <td>Quantity</td>
                <td>Subtotal</td>
            </tr>
        </thead>


        <tbody>






            <?php if (!empty($cart)): ?>
                <?php foreach ($cart as $id => $item) : ?>
                    <?php 
                        
                    $itemTotal = $item['price'] * $item['cart_quantity'];
                    ?>
                    <tr>
                        <td>
                            <form action="handle/handleDeleteCart.php" method="POST">
                                <?= csrfField() ?>

                                <input type="hidden"
                                    name="id"
                                    value="<?= $id ?>">

                                <button type="submit" class="btn btn-danger"
                                    onclick="return confirm('Remove this product?')">
                                    <i class="far fa-times-circle"></i>
                                </button>

                            </form>
                        </td>

                        <td>
                            <img
                                src="admin/upload/products/<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                                width="80">
                        </td>


                        <td>
                            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                        </td>


                        <td>
                            <?= number_format($item['price'] , 2) ?>
                        </td>


                        <td>
                            <form action="handle/handleUpdateCart.php" method="POST" style="display:flex;gap:6px;align-items:center;">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $id ?>">
                                <input type="number" name="quantity" min="0" value="<?= (int) $item['cart_quantity'] ?>" style="width:75px;" required>
                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                            </form>
                        </td>

                        <td>
                            <?= number_format($itemTotal , 2 ) ?>
                        </td>


                    </tr>
                <?php endforeach ?>
            <?php else: ?>

                <tr>
                    <td colspan="6">
                        Cart Is Empty
                    </td>
                </tr>
            <?php endif; ?>


        </tbody>


    </table>

</section>


<section id="cart-add" class="section-p1">

    <div id="coupon">

        <h3>Coupon</h3>

        <?php if (!empty($_SESSION['coupon_code'])): ?>
            <p>Applied coupon: <strong><?= htmlspecialchars($_SESSION['coupon_code'], ENT_QUOTES, 'UTF-8') ?></strong></p>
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

    </div>


    <div id="subTotal">

        <h3>Cart totals</h3>

        <table>

            <tr>
                <td>Subtotal</td>
                <td><?= number_format($subTotal , 2 ) ?></td>
            </tr>


            <tr>
                <td>Discount</td>
                <td>-<?= number_format($discount, 2) ?></td>
            </tr>

            <tr>
                <td>Shipping</td>
                <td>0.00</td>
            </tr>


            <tr>
                <td>Tax</td>
                <td>0.00</td>
            </tr>


            <tr>
                <td>
                    <strong>Total</strong>
                </td>

                <td>
                    <strong>
<?= number_format($grandTotal, 2) ?>
                    </strong>
                </td>
            </tr>

        </table>


        <?php if (!empty($cart)): ?>
            <a href="confirmOrder.php" class="btn btn-primary normal">Proceed to Checkout</a>
        <?php else: ?>
            <a href="shop.php" class="btn btn-primary normal">Continue Shopping</a>
        <?php endif; ?>


    </div>

</section>


<?php include 'inc/footer.php' ?>