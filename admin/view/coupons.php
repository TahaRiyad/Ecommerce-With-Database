<?php
require_once __DIR__ . '/../../helpers/session.php';
startSecureSession();
require_once '../inc/auth.php';
require_once '../../config/db.php';
require_once '../../helpers/security.php';

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing = null;
if ($editId) {
    $stmt = mysqli_prepare($conn, 'SELECT * FROM coupons WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $editId);
    mysqli_stmt_execute($stmt);
    $editing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}
$coupons = mysqli_query($conn, 'SELECT * FROM coupons ORDER BY id DESC');
$dateValue = function ($value) {
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
};

include 'header.php';
include 'sidebar.php';
include 'navbar.php';
?>
<div class="container-fluid page-body-wrapper"><div class="row w-100 m-0"><div class="content-wrapper">
<?php include '../../inc/errors.php'; ?>
<?php include '../../inc/success.php'; ?>

<div class="card mb-4"><div class="card-body">
    <h3 class="card-title"><?= $editing ? 'Edit Coupon' : 'Add Coupon' ?></h3>
    <form method="POST" action="../handle/handleSaveCoupon.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
        <div class="row">
            <div class="col-md-3 form-group"><label>Code</label>
                <input name="code" class="form-control" required maxlength="50" value="<?= e($editing['code'] ?? '') ?>"></div>
            <div class="col-md-3 form-group"><label>Type</label>
                <select name="discount_type" class="form-control">
                    <option value="percentage" <?= ($editing['discount_type'] ?? '') === 'percentage' ? 'selected' : '' ?>>Percentage %</option>
                    <option value="fixed" <?= ($editing['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed EGP</option>
                </select></div>
            <div class="col-md-3 form-group"><label>Discount Value</label>
                <input name="discount_value" type="number" step="0.01" min="0.01" class="form-control" required value="<?= e($editing['discount_value'] ?? '') ?>"></div>
            <div class="col-md-3 form-group"><label>Minimum Subtotal</label>
                <input name="min_subtotal" type="number" step="0.01" min="0" class="form-control" required value="<?= e($editing['min_subtotal'] ?? '0') ?>"></div>
            <div class="col-md-3 form-group"><label>Maximum Discount</label>
                <input name="max_discount" type="number" step="0.01" min="0.01" class="form-control" value="<?= e($editing['max_discount'] ?? '') ?>"></div>
            <div class="col-md-3 form-group"><label>Usage Limit</label>
                <input name="usage_limit" type="number" min="1" class="form-control" value="<?= e($editing['usage_limit'] ?? '') ?>"></div>
            <div class="col-md-3 form-group"><label>Starts At</label>
                <input name="starts_at" type="datetime-local" class="form-control" value="<?= e($dateValue($editing['starts_at'] ?? null)) ?>"></div>
            <div class="col-md-3 form-group"><label>Expires At</label>
                <input name="expires_at" type="datetime-local" class="form-control" value="<?= e($dateValue($editing['expires_at'] ?? null)) ?>"></div>
        </div>
        <div class="form-group form-check">
            <label class="form-check-label">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" <?= !$editing || !empty($editing['is_active']) ? 'checked' : '' ?>> Active
            </label>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Coupon' : 'Add Coupon' ?></button>
        <?php if ($editing): ?><a href="coupons.php" class="btn btn-secondary">Cancel</a><?php endif; ?>
    </form>
</div></div>

<div class="card"><div class="card-body">
    <h3 class="card-title">Coupons</h3>
    <div class="table-responsive"><table class="table table-bordered table-striped">
        <thead><tr><th>Code</th><th>Discount</th><th>Min Subtotal</th><th>Max Discount</th><th>Used</th><th>Validity</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($coupon = mysqli_fetch_assoc($coupons)): ?>
            <tr>
                <td><strong><?= e($coupon['code']) ?></strong></td>
                <td><?= number_format((float) $coupon['discount_value'], 2) ?><?= $coupon['discount_type'] === 'percentage' ? '%' : ' EGP' ?></td>
                <td><?= number_format((float) $coupon['min_subtotal'], 2) ?> EGP</td>
                <td><?= $coupon['max_discount'] === null ? '-' : number_format((float) $coupon['max_discount'], 2) . ' EGP' ?></td>
                <td><?= (int) $coupon['used_count'] ?><?= $coupon['usage_limit'] ? ' / ' . (int) $coupon['usage_limit'] : '' ?></td>
                <td><?= e($coupon['starts_at'] ?? 'Now') ?> → <?= e($coupon['expires_at'] ?? 'No expiry') ?></td>
                <td><span class="badge <?= !empty($coupon['is_active']) ? 'badge-success' : 'badge-secondary' ?>"><?= !empty($coupon['is_active']) ? 'Active' : 'Inactive' ?></span></td>
                <td>
                    <a href="coupons.php?edit=<?= (int) $coupon['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                    <form action="../handle/handleSaveCoupon.php" method="POST" style="display:inline;">
                        <?= csrfField() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                        <button type="submit" class="btn btn-warning btn-sm"><?= !empty($coupon['is_active']) ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form action="../handle/handleSaveCoupon.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this coupon?');">
                        <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table></div>
</div></div>
</div></div></div>
<?php include 'footer.php'; ?>
