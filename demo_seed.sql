USE ecommerce_course;

INSERT INTO categories (name, description) VALUES
('Summer Shirts', 'Demo category: lightweight printed summer shirts'),
('Classic Shirts', 'Demo category: everyday classic shirts'),
('Women''s Tops', 'Demo category: women''s tops and blouses'),
('Shorts', 'Demo category: casual summer shorts')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Colorful Summer Shirt', 'Demo product: colorful short-sleeve summer shirt.', 499.00, 20, 'demo-f1.jpg', 1
FROM categories WHERE name = 'Summer Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Colorful Summer Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Tropical Leaf Shirt', 'Demo product: tropical leaf print shirt.', 549.00, 18, 'demo-f2.jpg', 1
FROM categories WHERE name = 'Summer Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Tropical Leaf Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Vintage Floral Shirt', 'Demo product: vintage floral short-sleeve shirt.', 529.00, 15, 'demo-f3.jpg', 1
FROM categories WHERE name = 'Summer Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Vintage Floral Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Pink Blossom Shirt', 'Demo product: white shirt with pink blossom print.', 479.00, 22, 'demo-f4.jpg', 1
FROM categories WHERE name = 'Summer Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Pink Blossom Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Navy Floral Shirt', 'Demo product: navy shirt with floral print.', 519.00, 16, 'demo-f5.jpg', 1
FROM categories WHERE name = 'Summer Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Navy Floral Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Two-Tone Casual Shirt', 'Demo product: two-tone casual long-sleeve shirt.', 649.00, 12, 'demo-f6.jpg', 1
FROM categories WHERE name = 'Classic Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Two-Tone Casual Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Charcoal Mandarin Shirt', 'Demo product: charcoal mandarin-collar shirt.', 599.00, 14, 'demo-f7.jpg', 1
FROM categories WHERE name = 'Classic Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Charcoal Mandarin Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Patterned Women''s Blouse', 'Demo product: patterned women''s blouse.', 699.00, 10, 'demo-f8.jpg', 1
FROM categories WHERE name = 'Women''s Tops'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Patterned Women''s Blouse');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Light Blue Classic Shirt', 'Demo product: light blue long-sleeve classic shirt.', 579.00, 20, 'demo-n1.jpg', 1
FROM categories WHERE name = 'Classic Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Light Blue Classic Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Grey Striped Classic Shirt', 'Demo product: grey striped long-sleeve shirt.', 619.00, 13, 'demo-n2.jpg', 1
FROM categories WHERE name = 'Classic Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Grey Striped Classic Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'White Classic Shirt', 'Demo product: white long-sleeve classic shirt.', 559.00, 25, 'demo-n3.jpg', 1
FROM categories WHERE name = 'Classic Shirts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'White Classic Shirt');

INSERT INTO products (category_id, title, description, price, quantity, image, is_active)
SELECT id, 'Striped Summer Shorts', 'Demo product: striped casual summer shorts.', 449.00, 17, 'demo-n6.jpg', 1
FROM categories WHERE name = 'Shorts'
AND NOT EXISTS (SELECT 1 FROM products WHERE title = 'Striped Summer Shorts');