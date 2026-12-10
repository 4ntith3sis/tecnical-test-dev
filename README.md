# Deskora

## 1. Overview

Deskora is a guest-first storefront for desk and workspace accessories. Visitors can browse a seeded demo catalog, manage a guest cart, check out without creating an account, use a simulated payment flow, and track an order. Admin users can manage products, categories, inventory and orders, and view dashboard data.

## 2. Tech stack

- **Next.js 15, React 19, TypeScript, Tailwind CSS** — server-rendered storefront and typed customer/admin UI.
- **Laravel 12 / PHP 8.2** — REST API, validation, business rules and Sanctum authentication for admin routes.
- **PostgreSQL** — relational storage for catalog, inventory, carts and orders; shared database semantics across local and hosted environments.
- **Docker Compose** — repeatable local setup for frontend, API, scheduler and database.
- **Vercel + Railway** — frontend and API hosting respectively; staging is separate from production.

The public staging storefront Preview is at <https://deskora-staging-dml5fsyo4-4nt.vercel.app> and targets the Railway staging API. The Preview currently loads, but catalog/admin actions are not demo-ready until the API database authentication issue is resolved and migrations/seeds run. Cookie-based cart operations also require the frontend origin to be allowed by the API's CORS configuration.

## 3. Run locally

Requirements: Docker Desktop/Engine with Compose v2. From the repository root:

```sh
cp .env.example .env
# Edit .env: set unique local POSTGRES_PASSWORD and DESKORA_ADMIN_PASSWORD.
docker compose up -d --build
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed --force
```

Open the storefront at <http://localhost:3001>; API health is <http://localhost:8000/api/health>. The main seeder creates the admin account from `DESKORA_ADMIN_EMAIL` / `DESKORA_ADMIN_PASSWORD` and calls the idempotent demo catalog seeder (categories and products with starting inventory). Compose defaults are for local development only; choose your own local admin password and never reuse demo credentials on a public deployment.

Useful checks:

```sh
docker compose ps
docker compose exec backend php artisan migrate:status
docker compose exec backend ./vendor/bin/phpunit
docker compose exec frontend npm run typecheck
```

## 4. API endpoints

Base URL: `http://localhost:8000/api`. Successful responses generally use `{ "success": true, "message": "...", "data": ... }`; validation errors return HTTP 422. Admin routes require `Authorization: Bearer <token>`. Guest cart/order operations use capability cookies or their documented `X-Guest-Cart-Token` / `X-Order-Tracking-Token` headers.

| Method | Endpoint | Purpose / example |
|---|---|---|
| GET | `/health` | Health: `{"success":true,"data":{"status":"healthy"}}` |
| GET | `/categories` | List active categories. |
| GET | `/products?search=mat&page=1` | Filtered, paginated catalog. |
| GET | `/products/{slug}` | Product detail and availability. |
| GET | `/cart` | Read guest cart (guest capability required). |
| POST | `/cart/items` | Add item: `{"product_id":"<uuid>","quantity":1}`. |
| PATCH | `/cart/items/{itemId}` | Change quantity: `{"quantity":2}`. |
| DELETE | `/cart/items/{itemId}` | Remove a cart line. |
| POST | `/checkout` | Create order: `{"full_name":"Demo User","email":"demo@example.test","phone":"08123456789","shipping_address":"Demo address"}`. |
| GET | `/orders/track/{trackingToken}` | Track order using its capability token. |
| GET | `/orders/{orderId}/payment` | Read simulated payment instructions (order capability required). |
| PATCH | `/orders/{orderId}/payment/method` | Select method: `{"payment_method":"e_wallet"}`. |
| POST | `/orders/{orderId}/payment/confirm` | Confirm simulated payment before its deadline. |
| POST | `/admin/auth/login` | Admin login: `{"email":"admin@example.test","password":"…"}`; returns a Sanctum token. |
| GET/POST | `/admin/products` | List/create products (bearer token required). |
| GET/POST | `/admin/categories` | List/create categories (bearer token required). |
| GET/POST | `/admin/inventory` | View inventory/adjustments (bearer token required). |
| GET | `/admin/orders` | List and inspect orders (bearer token required). |
| GET | `/admin/dashboard?days=30` | Admin summary and analytics (bearer token required). |

Example catalog response shape:

```json
{"success":true,"message":"Products retrieved successfully.","data":[{"id":"<uuid>","name":"Orbit Felt Desk Mat","price":"349000.00","available":true}],"meta":{"current_page":1,"last_page":1,"per_page":12,"total":1}}
```

See [`docs/API.md`](docs/API.md) for the complete admin subroutes, filters, request fields and capability-header details. Simulated payment does not charge real money.

## 5. Known limitations

- Payment is a demo simulation; no payment gateway, shipping provider or real shipping charge is integrated.
- Catalog demo data is seeded, but there are no demo customer orders; create one through the guest checkout flow.
- Browser end-to-end tests and load tests are not configured; available automated checks are backend PHPUnit and frontend type/build checks.
- Hosted image uploads/storage persistence and scheduled expiry behavior require additional staging verification; the current demo should not be treated as production-hardened.
- Admin demo credentials are intentionally aligned with local Compose defaults for the requested walkthrough. Change them before sharing a public demo beyond the test window.
- Some deployment conveniences (custom domain, production observability, backups and operational alerts) are outside the demo scope.
