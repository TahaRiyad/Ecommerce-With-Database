USE ecommerce_course;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER status,
    ADD COLUMN IF NOT EXISTS discount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER subtotal,
    ADD COLUMN IF NOT EXISTS coupon_code VARCHAR(50) NULL AFTER discount;

CREATE TABLE IF NOT EXISTS coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    max_discount DECIMAL(12,2) NULL,
    usage_limit INT UNSIGNED NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at DATETIME NULL,
    expires_at DATETIME NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupons_code (code)
);

INSERT INTO coupons
    (code, discount_type, discount_value, min_subtotal, max_discount, usage_limit, is_active)
VALUES
    ('WELCOME10', 'percentage', 10.00, 500.00, 200.00, NULL, 1),
    ('SAVE20', 'percentage', 20.00, 1500.00, 500.00, NULL, 1),
    ('FLAT100', 'fixed', 100.00, 1000.00, NULL, NULL, 1)
ON DUPLICATE KEY UPDATE
    discount_type = VALUES(discount_type),
    discount_value = VALUES(discount_value),
    min_subtotal = VALUES(min_subtotal),
    max_discount = VALUES(max_discount),
    is_active = VALUES(is_active);
