# Deskora database overview

PostgreSQL is the only supported application database. Apply forward-only migrations with `php artisan migrate --force`; never use SQLite for feature tests.

```mermaid
erDiagram
 CATEGORIES ||--o{ PRODUCTS : groups
 PRODUCTS ||--o{ PRODUCT_IMAGES : has
 PRODUCTS ||--o{ PRODUCT_VARIANTS : offers
 PRODUCTS ||--o| INVENTORY : stocks
 PRODUCT_VARIANTS ||--o| INVENTORY : stocks
 PRODUCTS ||--o{ INVENTORY_MOVEMENTS : records
 PRODUCT_VARIANTS ||--o{ INVENTORY_MOVEMENTS : records
 CARTS ||--o{ CART_ITEMS : contains
 ORDERS ||--o{ ORDER_ITEMS : snapshots
 ORDERS ||--o{ PAYMENTS : billed
 ORDERS ||--o{ ORDER_STATUS_HISTORIES : tracks
 PAYMENTS ||--o{ PAYMENT_ATTEMPTS : attempts
```

Key constraints and rules: product/category slugs and SKU/order number/tracking hash are unique; inventory has exactly one product-or-variant owner; inventory quantity cannot become negative via supported adjustment/payment operations; order items store immutable customer-time product/SKU/price/quantity snapshots; a guest order has no account relationship; payment method is nullable until guest selection and otherwise whitelisted; payment status is pending/paid/expired/failed; order status is pending_payment/processing/shipped/completed/cancelled. `payments.expires_at` is the authoritative five-minute deadline and `orders.expires_at` mirrors it. A partial unique index guards payment inventory deduction movements. See `backend/ERD.md` and `backend/foundation/database/migrations/` for full schema history.
