# Deskora API reference

Base URL: `http://localhost:8000/api`. JSON endpoints return `{success,message,data}` and validation errors return HTTP 422 with an `errors` map. Admin endpoints require `Authorization: Bearer <Sanctum token>`. Guest cart endpoints use the `deskora_guest_cart` cookie or `X-Guest-Cart-Token`; payment endpoints require the order capability cookie or `X-Order-Tracking-Token`.

## Public catalog

| Method | Path | Notes |
|---|---|---|
| GET | `/health` | API health |
| GET | `/categories` | Active categories |
| GET | `/products` | Search, category, sort, direction, page, per_page |
| GET | `/products/{slug}` | Product detail by slug |

## Guest cart and checkout

| Method | Path | Notes |
|---|---|---|
| GET | `/cart` | Guest capability required |
| POST | `/cart/items` | Product/variant and quantity |
| PATCH | `/cart/items/{itemId}` | Quantity update |
| DELETE | `/cart/items/{itemId}` | Remove line |
| POST | `/checkout` | Customer snapshot fields: `full_name`, `email`, `phone`, `shipping_address`; backend calculates amount and issues order tracking capability |

## Tracking and simulated payment

| Method | Path | Notes |
|---|---|---|
| GET | `/orders/track/{trackingToken}` | Capability URL; return minimal tracking details |
| GET | `/orders/{orderId}/payment` | Capability header/cookie required |
| PATCH | `/orders/{orderId}/payment/method` | JSON `{ "payment_method": "bank_transfer|e_wallet|virtual_account" }` |
| POST | `/orders/{orderId}/payment/confirm` | Empty JSON; server validates the 5-minute deadline and current stock |
| GET | `/orders/{orderId}/payment/status` | Capability header/cookie required |

Payment amount, status, reference and deadline are server-controlled. Simulation does not move real money.

## Admin

Login is `POST /admin/auth/login` with email/password; logout is `POST /admin/auth/logout`; current session is `GET /admin/auth/me`. Authenticated routes include `GET /admin/dashboard?days=30`, catalog CRUD under `/admin/products` and `/admin/categories`, inventory listing/adjustment/movements under `/admin/inventory`, and order listing/detail/status under `/admin/orders`. Inventory adjustment body is `{ "quantity_change": 3, "reason": "Restock" }`; negative changes cannot make stock negative. Order status body accepts `order_status` and optional `note`; payment status is never accepted as an admin mutation.

### Example

```sh
curl -H 'X-Order-Tracking-Token: <64-hex-capability>' \
  http://localhost:8000/api/orders/<order-uuid>/payment
```

Errors include 401 for admin unauthenticated access, 404 for invalid guest order capability, 409 for non-payable/expired/insufficient-stock payment confirmation, and 422 for invalid request fields.
