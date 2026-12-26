# Ecommerce With Database

Local PHP/MySQL ecommerce store with customer accounts, cart, coupons,
checkout, customer order history and an admin panel.

## Local run (XAMPP)

1. Start Apache and MySQL in XAMPP.
2. Import `ecommerce_schema.sql` once for a fresh database.
3. For an existing database, import `checkout_task_migration.sql` and
   `review_migration.sql`.
4. Open `http://localhost/Ecommerce-With-Database/`.
5. Admin: `http://localhost/Ecommerce-With-Database/admin/view/login.php`.

Database settings default to the local XAMPP values in `config/db.php` and can
be overridden with `ECOM_DB_HOST`, `ECOM_DB_USER`, `ECOM_DB_PASSWORD`,
`ECOM_DB_NAME` and `ECOM_DB_PORT` environment variables.

## Demo coupons

- `WELCOME10`: 10% off, maximum 200 EGP, minimum subtotal 500 EGP.
- `SAVE20`: 20% off, maximum 500 EGP, minimum subtotal 1500 EGP.
- `FLAT100`: 100 EGP off, minimum subtotal 1000 EGP.

Coupons can be added, edited, activated/deactivated and deleted from
Admin → Coupons. Used coupons are deactivated instead of deleted.

## Important behavior

- Checkout requires a customer login.
- Order prices, stock and coupon discounts are recalculated on the server.
- Cancelling an order restores stock and coupon usage.
- Reopening a cancelled order deducts stock and coupon usage again only when
  stock and coupon limits allow it.
- Products/categories that are referenced by orders/products cannot be deleted;
  deactivate the product or move its products first.
