# Deskora

Deskora is a guest-first Desk Setup & Workspace Accessories storefront: “Make Your Workspace Better.” Customers browse products, keep a persistent guest cart, place an order without registration, pay through an explicitly simulated payment flow, and track their order. Administrators manage catalog, inventory, orders, payment read-only details, and store analytics.

## Architecture

- **Frontend:** Next.js 15 App Router, React 19, TypeScript, Tailwind CSS.
- **Backend:** Laravel 12 REST API, Sanctum bearer authentication for admin.
- **Database:** PostgreSQL 17 only; no SQLite fallback.
- **Runtime:** Docker Compose network `deskora`; PostgreSQL database volume `postgres_data`; uploaded files persist in `backend_public`.
- **Boundaries:** Frontend calls API; Laravel is source of truth for prices, stock, order/payment state and deadlines. Guest cart/order capabilities are random tokens; customers have no accounts.

## Staging deployment

Vercel/Railway staging topology, environment variable guidance, safe database migration procedure, scheduler/storage setup, smoke checklist, and current deployment verdict are documented under [`docs/deployment/`](docs/deployment/STAGING_ARCHITECTURE.md). No hosted staging resources are provisioned by local development; never point a staging scheduler or deployment at the Compose development database.

## Requirements and setup

Install Docker Engine/Desktop with Compose v2. From repository root:

```sh
cp .env.example .env
docker compose up -d --build
docker compose ps
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed
```

Open `http://localhost:3001`; API health is `http://localhost:8000/api/health`. The default Compose file requires setting the local `DESKORA_ADMIN_EMAIL` and `DESKORA_ADMIN_PASSWORD` in root `.env` before `db:seed`; use a unique local password. Do not use development credentials in production. The seeder creates an admin and idempotent demo catalog. It does not create customer accounts or demo customer orders.

## Environment

Root `.env.example` configures Compose/PostgreSQL ports and credentials. `frontend/.env.example` documents browser API URL, internal Docker API URL, and canonical site URL. `backend/.env.example` documents Laravel/Postgres and low stock threshold. Compose injects local development values into containers; provide a fresh secure `APP_KEY`, strong database/admin credentials, HTTPS URLs, and production `APP_ENV=production`, `APP_DEBUG=false`, secure cookie/CORS domains for deployment. No production secret belongs in source control or `NEXT_PUBLIC_*`.

Important variables: `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD`, `POSTGRES_PORT`, `FRONTEND_PORT`, `BACKEND_PORT`, `NEXT_PUBLIC_API_URL`, `INTERNAL_API_URL`, `NEXT_PUBLIC_SITE_URL`, `LOW_STOCK_THRESHOLD`, `DESKORA_ADMIN_EMAIL`, `DESKORA_ADMIN_PASSWORD`.

## Common commands

```sh
docker compose up -d --build
docker compose ps
docker compose logs -f frontend backend scheduler postgres
docker compose exec backend php artisan migrate --force
docker compose exec backend php artisan db:seed
docker compose exec backend php artisan db:show
docker compose exec backend ./vendor/bin/phpunit
docker compose exec frontend npm run typecheck
docker compose exec frontend npm run build
docker compose exec backend php artisan schedule:list
docker compose down
```

`docker compose down` preserves named volumes. Do **not** use `docker compose down -v` against data you need. Scheduler service runs Laravel `schedule:work`; the expiration task processes due pending simulated payments. Product/category image files are written to the persistent public storage volume.

## Project structure

```text
frontend/src/app/       Next.js customer and admin routes
frontend/src/components Shared storefront/admin components
frontend/src/lib/       API clients and providers
backend/foundation/     Laravel source overlay: app, routes, migrations, tests, seeders
backend/Dockerfile      Laravel skeleton/runtime image
docs/API.md             API endpoint reference
docs/DATABASE.md        relational model and business constraints
backend/ERD.md          Mermaid ERD and schema notes
AI_USAGE.md             AI assistance disclosure
compose.yaml            frontend, backend, scheduler, PostgreSQL
```

## Features and routes

Customer: `/`, `/products`, `/products/[slug]`, `/categories/[slug]`, `/cart`, `/checkout`, `/payment/[orderId]`, `/payment/success/[orderId]`, `/payment/expired/[orderId]`, `/order/track/[trackingToken]`.

Admin: `/admin/login`, `/admin`, `/admin/products`, `/admin/categories`, `/admin/inventory`, `/admin/orders`. Admin API requires Sanctum bearer token. Payment status is never manually editable. See [API docs](docs/API.md).

Simulated payment supports Bank Transfer, E-Wallet, and Virtual Account dummy instructions. Confirmation always succeeds before server deadline only if current stock remains; payments expire at exactly five minutes from payment creation. No actual financial provider is called. Stock is deducted only after payment confirmation, atomically, with inventory movement records. Shipping is Rp0 and is not charged.

## Database and migrations

PostgreSQL migrations live under `backend/foundation/database/migrations/`; source is copied into the generated Laravel app at container startup. Use forward migrations (`migrate --force`), not `migrate:fresh` on persistent data. Details and constraints are in [database docs](docs/DATABASE.md) and `backend/ERD.md`.

## Testing and limitations

Backend uses PHPUnit against PostgreSQL. Frontend currently has TypeScript checking and production build commands; no dedicated component/browser test framework is configured. Automated Docker commands above cover the available suite. Browser E2E, viewport-by-viewport manual checks, production image deployment and load testing require an operator/browser or a production-like environment and are not implied by successful typecheck/build.

## Troubleshooting

- Check readiness: `docker compose ps`; inspect logs for the failing service.
- API startup/database: `docker compose exec backend php artisan db:show`; verify Compose Postgres variables and health status.
- Missing source copied into Laravel: restart/recreate backend with `docker compose up -d --build backend`.
- Upload URL: ensure Laravel public storage symlink exists (`docker compose exec backend php artisan storage:link`) and named volume `backend_public` is mounted.
- Scheduler: `docker compose logs -f scheduler` and `docker compose exec backend php artisan schedule:list`.
- Keep database volume; do not remove with `down -v` for routine restarts.
