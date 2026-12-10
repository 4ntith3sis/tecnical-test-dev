# Deskora Phase 2 — ERD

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
  PRODUCTS ||--o{ CART_ITEMS : selected
  PRODUCT_VARIANTS ||--o{ CART_ITEMS : selected
  ORDERS ||--o{ ORDER_ITEMS : snapshots
  ORDERS ||--o{ ORDER_STATUS_HISTORIES : tracks
  ORDERS ||--o{ PAYMENTS : billed
  PAYMENTS ||--o{ PAYMENT_ATTEMPTS : attempts
```

`users` is reserved for admins and connects to Sanctum tokens; it has no customer relationship. Carts are identified by a unique random guest token and have no user ID. Orders also have no user ID: contact/shipping details and product name/SKU/unit price are immutable checkout snapshots. Product/category FKs on historical lines and movements are nullable with `SET NULL`; live references are restricted from deletion by default. Inventory has exactly one non-null product or variant reference, enforced by a PostgreSQL check. Payments have an authoritative expiry timestamp; order expiry mirrors it.
