<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';
require_once '../../helpers/coupon.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken()) {
    $_SESSION['errors'] = ['Invalid coupon request'];
    header('location:../view/coupons.php');
    exit;
}

$action = (string) ($_POST['action'] ?? 'save');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($action === 'delete') {
    if (!$id) {
        $_SESSION['errors'] = ['Invalid coupon ID'];
        header('location:../view/coupons.php');
        exit;
    }
    $stmt = mysqli_prepare($conn, 'SELECT used_count FROM coupons WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $coupon = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$coupon) {
        $_SESSION['errors'] = ['Coupon not found'];
    } elseif ((int) $coupon['used_count'] > 0) {
        $_SESSION['errors'] = ['Used coupons cannot be deleted. Deactivate it instead.'];
    } else {
        $stmt = mysqli_prepare($conn, 'DELETE FROM coupons WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['success'] = ['Coupon deleted successfully'];
    }
    header('location:../view/coupons.php');
    exit;
}

if ($action === 'toggle') {
    if (!$id) {
        $_SESSION['errors'] = ['Invalid coupon ID'];
        header('location:../view/coupons.php');
        exit;
    }
    $stmt = mysqli_prepare($conn, 'UPDATE coupons SET is_active = NOT is_active WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['success'] = ['Coupon status updated'];
    header('location:../view/coupons.php');
    exit;
}

$code = normalizeCouponCode((string) ($_POST['code'] ?? ''));
$discountType = (string) ($_POST['discount_type'] ?? '');
$discountValue = filter_input(INPUT_POST, 'discount_value', FILTER_VALIDATE_FLOAT);
$minSubtotal = filter_input(INPUT_POST, 'min_subtotal', FILTER_VALIDATE_FLOAT);
$maxDiscountRaw = trim((string) ($_POST['max_discount'] ?? ''));
$maxDiscount = $maxDiscountRaw === '' ? null : filter_var($maxDiscountRaw, FILTER_VALIDATE_FLOAT);
$usageLimitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
$usageLimit = $usageLimitRaw === '' ? null : filter_var($usageLimitRaw, FILTER_VALIDATE_INT);
$startsAt = trim((string) ($_POST['starts_at'] ?? ''));
$expiresAt = trim((string) ($_POST['expires_at'] ?? ''));
$isActive = isset($_POST['is_active']) ? 1 : 0;
$errors = [];

if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) $errors[] = 'Coupon code must be 3-50 letters, numbers, dashes or underscores';
if (!in_array($discountType, ['percentage', 'fixed'], true)) $errors[] = 'Invalid discount type';
if ($discountValue === false || $discountValue === null || $discountValue <= 0) $errors[] = 'Discount value must be greater than zero';
if ($discountType === 'percentage' && $discountValue > 100) $errors[] = 'Percentage discount cannot exceed 100%';
if ($minSubtotal === false || $minSubtotal === null || $minSubtotal < 0) $errors[] = 'Minimum subtotal cannot be negative';
if ($maxDiscountRaw !== '' && ($maxDiscount === false || $maxDiscount <= 0)) $errors[] = 'Maximum discount must be greater than zero';
if ($usageLimitRaw !== '' && ($usageLimit === false || $usageLimit <= 0)) $errors[] = 'Usage limit must be greater than zero';

$startsAtValue = null;
$expiresAtValue = null;
foreach ([['starts_at', $startsAt], ['expires_at', $expiresAt]] as [$field, $value]) {
    if ($value === '') continue;
    $date = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value);
    if (!$date) {
        $errors[] = 'Invalid ' . str_replace('_', ' ', $field);
    } elseif ($field === 'starts_at') {
        $startsAtValue = $date->format('Y-m-d H:i:s');
    } else {
        $expiresAtValue = $date->format('Y-m-d H:i:s');
    }
}
if ($startsAtValue && $expiresAtValue && $expiresAtValue <= $startsAtValue) {
    $errors[] = 'Expiry date must be after start date';
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header('location:../view/coupons.php' . ($id ? '?edit=' . $id : ''));
    exit;
}

try {
    if ($id) {
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE coupons
             SET code = ?, discount_type = ?, discount_value = ?, min_subtotal = ?,
                 max_discount = ?, usage_limit = ?, starts_at = ?, expires_at = ?, is_active = ?
             WHERE id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'ssdddissii', $code, $discountType, $discountValue, $minSubtotal, $maxDiscount, $usageLimit, $startsAtValue, $expiresAtValue, $isActive, $id);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO coupons
                (code, discount_type, discount_value, min_subtotal, max_discount, usage_limit, starts_at, expires_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'ssdddissi', $code, $discountType, $discountValue, $minSubtotal, $maxDiscount, $usageLimit, $startsAtValue, $expiresAtValue, $isActive);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['success'] = [$id ? 'Coupon updated successfully' : 'Coupon added successfully'];
} catch (mysqli_sql_exception $e) {
    $_SESSION['errors'] = [$e->getCode() === 1062 ? 'Coupon code already exists' : 'Could not save coupon'];
}
header('location:../view/coupons.php');
exit;
