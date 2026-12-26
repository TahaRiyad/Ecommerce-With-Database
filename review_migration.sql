USE ecommerce_course;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_messages_read_created (is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_newsletter_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE products
    ADD INDEX IF NOT EXISTS idx_products_category_active (category_id, is_active),
    ADD INDEX IF NOT EXISTS idx_products_active_quantity (is_active, quantity),
    ADD CONSTRAINT IF NOT EXISTS chk_products_price_positive CHECK (price > 0),
    ADD CONSTRAINT IF NOT EXISTS chk_products_quantity_nonnegative CHECK (quantity >= 0);

ALTER TABLE orders
    ADD INDEX IF NOT EXISTS idx_orders_user_created (user_id, created_at),
    ADD INDEX IF NOT EXISTS idx_orders_status_created (status, created_at),
    ADD CONSTRAINT IF NOT EXISTS chk_orders_amounts_nonnegative CHECK (subtotal >= 0 AND discount >= 0 AND total >= 0 AND discount <= subtotal);

ALTER TABLE order_items
    ADD INDEX IF NOT EXISTS idx_order_items_order (order_id),
    ADD INDEX IF NOT EXISTS idx_order_items_product (product_id),
    ADD CONSTRAINT IF NOT EXISTS chk_order_items_quantity_positive CHECK (quantity > 0),
    ADD CONSTRAINT IF NOT EXISTS chk_order_items_price_nonnegative CHECK (unit_price >= 0);

ALTER TABLE coupons
    ADD INDEX IF NOT EXISTS idx_coupons_active_validity (is_active, starts_at, expires_at),
    ADD CONSTRAINT IF NOT EXISTS chk_coupons_discount_positive CHECK (discount_value > 0),
    ADD CONSTRAINT IF NOT EXISTS chk_coupons_percentage_max CHECK (discount_type <> 'percentage' OR discount_value <= 100),
    ADD CONSTRAINT IF NOT EXISTS chk_coupons_amounts_nonnegative CHECK (min_subtotal >= 0 AND (max_discount IS NULL OR max_discount > 0)),
    ADD CONSTRAINT IF NOT EXISTS chk_coupons_usage CHECK (used_count >= 0 AND (usage_limit IS NULL OR usage_limit > 0));
