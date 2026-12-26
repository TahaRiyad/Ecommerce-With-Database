<?php

function normalizeCouponCode(string $code): string
{
    return strtoupper(trim($code));
}

function findActiveCoupon(mysqli $conn, string $code, bool $forUpdate = false): ?array
{
    $code = normalizeCouponCode($code);
    if ($code === '') {
        return null;
    }

    $sql = "SELECT *
            FROM coupons
            WHERE code = ?
              AND is_active = 1
              AND (starts_at IS NULL OR starts_at <= NOW())
              AND (expires_at IS NULL OR expires_at >= NOW())
              AND (usage_limit IS NULL OR used_count < usage_limit)
            LIMIT 1";

    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $coupon = mysqli_fetch_assoc($result) ?: null;
    mysqli_stmt_close($stmt);

    return $coupon;
}

function calculateCouponDiscount(array $coupon, float $subtotal): float
{
    if ($subtotal < (float) $coupon['min_subtotal']) {
        return 0.0;
    }

    if ($coupon['discount_type'] === 'percentage') {
        $discount = $subtotal * ((float) $coupon['discount_value'] / 100);
    } else {
        $discount = (float) $coupon['discount_value'];
    }

    if (!empty($coupon['max_discount'])) {
        $discount = min($discount, (float) $coupon['max_discount']);
    }

    return round(min($discount, $subtotal), 2);
}

function couponDiscountForSubtotal(mysqli $conn, float $subtotal): array
{
    $code = normalizeCouponCode((string) ($_SESSION['coupon_code'] ?? ''));
    if ($code === '') {
        return ['coupon' => null, 'discount' => 0.0, 'error' => null];
    }

    $coupon = findActiveCoupon($conn, $code);
    if (!$coupon) {
        unset($_SESSION['coupon_code']);
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Coupon is invalid or expired'];
    }

    if ($subtotal < (float) $coupon['min_subtotal']) {
        return [
            'coupon' => $coupon,
            'discount' => 0.0,
            'error' => 'Coupon requires a minimum subtotal of '
                . number_format((float) $coupon['min_subtotal'], 2) . ' EGP',
        ];
    }

    return [
        'coupon' => $coupon,
        'discount' => calculateCouponDiscount($coupon, $subtotal),
        'error' => null,
    ];
}
