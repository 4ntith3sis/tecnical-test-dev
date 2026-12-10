# Deskora — Project Audit

Audit baseline: 2026-12-10. Scope is the checked-out workspace and the running local Docker Compose stack. No application files or data were intentionally changed during this audit; QA reports are the only additions.

## Overview and architecture

- Monorepo with Next.js 15 / React 19 / TypeScript and Laravel 12 / PHP 8.2 REST API.
- PostgreSQL 17 is the configured runtime database; Laravel Sanctum bearer tokens protect admin APIs. Customers use guest cart and order tracking capabilities.
- Compose services: frontend, backend, scheduler, PostgreSQL. Frontend uses `INTERNAL_API_URL` for server requests and `NEXT_PUBLIC_API_URL` for browser requests.
- Backend-owned transaction flows are in CartController, CheckoutController, and SimulatedPaymentController. Product/catalog and admin APIs are Laravel controllers.

## Module inventory

| Module | Routes / files | Main dependencies |
|---|---|---|
| Public storefront | `/`, `/products`, `/products/[slug]`, `/categories/[slug]`; `frontend/src/app` | catalog API, product/category models |
| Guest cart | `/cart`; `CartController`, `cart-provider.tsx` | opaque guest token cookie, carts/items, inventory |
| Checkout/orders | `/checkout`, `/order/confirmation/[trackingToken]`, `/order/track/[trackingToken]`; `CheckoutController`, `OrderTrackingController` | cart, order snapshots, payment |
| Simulated payment | `/payment/[orderId]`, success/expired; `SimulatedPaymentController`, expiry command | order/payment/inventory/status history, scheduler |
| Admin | `/admin/**`; admin controllers and Sanctum | users/tokens, catalog, inventory, orders |
| Database/bootstrap | migrations, seeders, `docker-entrypoint.sh` | PostgreSQL and persistent named volumes |

There are 38 registered routes in the runtime route list, including the default web root route and API routes. The frontend production build lists 26 App Router routes.

## Structure and maintainability observations

- The workspace is not a Git repository (`git status` returned “not a git repository”), so a baseline diff and tracked-file provenance could not be established.
- `backend/` contains a generated Laravel runtime skeleton and `backend/foundation/` source overlay. There are also nested duplicate-looking paths such as `backend/app/app`, `backend/bootstrap/bootstrap`, `backend/database/database`, `backend/tests/tests`, and `backend/config/config`. The entrypoint copies the foundation overlay into the runtime at startup. This makes the source of truth and review path non-obvious; investigate before production packaging.
- `backend/docker-entrypoint.sh` runs `composer update` on first runtime initialization and copies source files at startup. This is nondeterministic compared to a locked production build and is not a production image workflow.
- API/controllers/models contain many compressed one-line implementations, increasing review and maintenance risk.
- `frontend/package.json` exposes typecheck/build only; no ESLint or JS unit/component test script/dependency is configured.
- No repository-level API integration/E2E/browser test tool was found in package manifests.
- `docs/API.md`, `docs/DATABASE.md`, root/backend READMEs and `AI_USAGE.md` exist; requirement-by-requirement documentation consistency still needs a human review, especially the runtime/foundation split.
- `Study Case — Technical Test Developer.pdf` was not found in the workspace, so explicit document-to-implementation mapping is blocked.

## Infrastructure findings

- Compose config points runtime DB to PostgreSQL and defines a PostgreSQL health check and persistent named volumes.
- Dev Compose hardcodes a development `APP_KEY` and default admin password, enables `APP_DEBUG` by default, exposes PostgreSQL on host, and uses HTTP localhost URLs. These are dev-only settings and must not be reused for production.
- Uploaded public storage is in named volumes locally; no production object-storage integration was verified.
- Scheduler runs `schedule:work`; payment expiry task is registered every minute.
- Docker runtime starts `php artisan serve`, suitable for local development but not a hardened production web server.

## Source findings and risk inventory

Confirmed by runtime test: frontend root and `/products` initially returned HTTP 500 while build/typecheck passed; frontend log showed missing `.next/server` chunk. Compose dev artifacts have since been isolated under `.next-dev`, and the route smoke recheck passed. See bug report QA-001.

Additional important result: PHPUnit initially booted against `local/deskora` despite the XML declaring `deskora_test`, and `RefreshDatabase` cleared development data (QA-004). This was remediated with an early test bootstrap and a base TestCase guard requiring `testing/deskora_test`; the complete suite then passed and post-suite counts confirmed development data remained intact (8 products/4 categories).

Code/config risks requiring follow-up: production build provenance and environment injection; persistent image storage; deployment CORS/cookie domain/TLS settings; high-volume query behavior; setup process doing composer update; fallback development credentials. No finding here asserts an exploit unless backed by an executed test in `06_SECURITY_QA.md`.
