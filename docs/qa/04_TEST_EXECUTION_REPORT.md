# Deskora — Test Execution Report

Date: 2026-12-10. Secrets, tokens and credentials are intentionally omitted.

## Executed commands and evidence

| Test | Command / method | Actual result | Status |
|---|---|---|---|
| Runtime services | `docker compose ps` | backend/frontend/scheduler up; PostgreSQL healthy | PASS |
| Test DB isolation (initial) | PostgreSQL metadata + post-test row-count/bootstrap checks | PHPUnit had booted with `local/deskora`, and `RefreshDatabase` cleared the development DB; fixed with early PHPUnit bootstrap and runtime guard (QA-004) | FAIL, remediated |
| Frontend typecheck | `docker compose exec -T frontend npm run typecheck` | `tsc --noEmit` exits 0 | PASS |
| Frontend prod build | `docker compose exec -T frontend npm run build` | Next.js optimized build; 26 routes emitted; completed successfully | PASS |
| PHPUnit (before isolation fix) | `docker compose exec -T backend ./vendor/bin/phpunit` | `OK (34 tests, 243 assertions)`, but process used dev DB; result superseded | PASS tests / FAIL isolation |
| Artisan test shortcut | `docker compose exec -T backend php artisan test` | `Command "test" is not defined.` | FAIL (unsupported command; PHPUnit directly passed) |
| Routes | `docker compose exec -T backend php artisan route:list --except-vendor` | 38 routes listed | PASS |
| Scheduler | `docker compose exec -T backend php artisan schedule:list` | `payments:expire` scheduled every minute | PASS |
| API health GET | HTTP GET `/api/health` | 200 healthy JSON | PASS |
| API categories GET | HTTP GET `/api/categories` | Initial 200 empty; after recovery returns seeded categories | PASS |
| API products GET | HTTP GET `/api/products?per_page=3` | Initial 200 empty; after recovery total 8 products | PASS |
| Admin unauthenticated GET | HTTP GET `/api/admin/dashboard` | 401 JSON `Unauthenticated.` | PASS |
| Random tracking GET | HTTP GET `/api/orders/track/not-a-valid-token` | 404 `Order not found.` | PASS |
| Frontend route smoke | HTTP GET `/`, `/products`, `/admin` | `/` 500, `/products` 500, `/admin` 200; subsequent payment request exceeded 120s shell timeout | FAIL / BLOCKED |
| Runtime frontend log | `docker compose logs --tail=100 frontend` | `Cannot find module './195.js'` from `.next/server` runtime bundles | Evidence for QA-001; build had just run, causality uncertain |
| Catalog recovery | `php artisan deskora:ensure-demo-catalog` after confirming 0 products/0 categories | 8 products and 4 categories; no pre-existing product rows existed | PASS |
| Frontend output isolation | Compose frontend now sets `NEXT_DIST_DIR=.next-dev`; dev service recreated | `/` 200, `/products` 200, `/admin/login` 200 after startup retry | PASS |
| Catalog API post-recovery | GET `/api/products?per_page=20` | total 8; demo names returned | PASS |
| Regression recheck | `npm run typecheck`; PHPUnit | typecheck successful; `OK (34 tests, 243 assertions)` | PASS |
| Product/category detail smoke | GET public API product detail; frontend seeded product and category paths | 200 for each | PASS |
| Test isolation remediation | Early bootstrap sets testing env; base TestCase rejects any environment/database except `testing/deskora_test` | Guard applied before feature tests; test APP_KEY corrected to valid 32-byte AES key | PASS |
| Full PHPUnit after guard | `docker compose exec -T backend ./vendor/bin/phpunit` | `OK (34 tests, 243 assertions)` | PASS |
| Post-suite database counts | PostgreSQL counts in `deskora` and `deskora_test` | Dev: 8 products/4 categories; test DB: 0 products/0 categories | PASS |
| Final catalog/API verification | PostgreSQL counts + public API read | DB `deskora`: 8 products, 4 categories; API total 8 | PASS |
| Demo catalog command repeat | `php artisan deskora:ensure-demo-catalog` on populated runtime DB | Explicitly reports existing products unchanged; row counts remain 8/4 | PASS |
| Catalog hardening regression | Focused test, then full PHPUnit | 1 test/8 assertions; full suite 34 tests/247 assertions | PASS |
| Backend restart cycle 1 | Restart backend only; run ensure-catalog; query PostgreSQL counts and health endpoint | Command left existing catalog unchanged; counts remained 8 products/4 categories; `/api/health` HTTP 200 | PASS |
| Backend restart cycle 2 | Restart backend only; wait for service; run ensure-catalog; query PostgreSQL counts and health endpoint | Service returned healthy; command left catalog unchanged; counts remained 8/4; `/api/health` HTTP 200 | PASS |
| Isolated guest cart/checkout/payment feature E2E | `docker compose exec -T backend ./vendor/bin/phpunit --filter='GuestCartTest|GuestCheckoutTest|SimulatedPaymentTest'` | 13 tests / 117 assertions passed; exercises guest cart, checkout, payment success/idempotency, expiry, and insufficient-stock rollback | PASS (isolated `deskora_test`; not live browser E2E) |
| Development data safety after E2E suite | PostgreSQL counts for products/categories/orders/carts in `deskora` and `deskora_test` | Dev: 8/4/0/0; test: 0/0/0/0 after suite transactions | PASS |
| Scheduler registration | `docker compose exec -T backend php artisan schedule:list` | `payments:expire` registered every minute | PASS (registration only) |
| Scheduler safe test-DB invocation | Run `payments:expire` once with process env `APP_ENV=testing DB_DATABASE=deskora_test` | `Expired 0 payment(s)`; test DB had 0 pending payments/orders | PASS, no fixture to expire |
| Scheduler service environment safety | Inspect scheduler container environment | Scheduler uses `APP_ENV=local DB_DATABASE=deskora`; did not run its ticking worker against development records | BLOCKED for live expiry timing; intentionally not triggered |
| Browser automation availability | Check common browser executables and installed Playwright/Puppeteer/axe packages in containers | No browser automation executable/package found | BLOCKED |
| Latest frontend checks | `npm run typecheck`; `npm run build` | Typecheck exited 0; production build compiled and generated all 26 routes | PASS |
| Local production-config readiness probe | `php artisan config:show cors`; `php artisan about --only=environment` | CORS allows localhost origins; environment is `local` and debug enabled | FAIL for production readiness; expected local configuration |

## Follow-up after user requested remediation

The user explicitly authorized restoring the empty catalog and resolving the storefront runtime issue. Investigation found PHPUnit booted with `local/deskora` despite the XML declaring `deskora_test`. An early bootstrap now sets test variables before Laravel, and the base TestCase rejects any effective database other than `deskora_test`. After catalog command hardening, the full suite passed (34 tests/247 assertions); post-suite PostgreSQL counts confirmed `deskora` retained 8 products/4 categories while `deskora_test` remained empty. `deskora:ensure-development-admin` was also run (creates only if absent).

Compose development output was changed from shared `.next` to `.next-dev` via `NEXT_DIST_DIR`; build script writes production output to `.next`. Frontend service was recreated. Routes `/`, `/products`, `/admin/login`, and seeded product/category detail routes returned 200 after startup. This establishes local storefront routing after isolating build/dev artifacts. Test DB isolation was fixed and verified (QA-004). Catalog seeding now uses a transaction and PostgreSQL table lock; two backend-only restart cycles preserved the 8/4 catalog and health endpoint. The historical intermittent observation remains not conclusively root-caused and should be monitored in a fresh isolated environment (QA-005).

No browser-driven live cart/checkout/payment journey was run. Targeted backend feature E2E tests ran against isolated PostgreSQL: 13 tests/117 assertions passed for cart, checkout, paid/expired/insufficient-stock and idempotency scenarios. Development data remained unchanged (8 products, 4 categories, 0 orders, 0 carts). Scheduler registration is verified, and a one-off expiry command ran against the empty test DB; real-time scheduled expiry was not exercised because the scheduler service targets development `deskora`. Browser automation tools were not found in the containers, so UI journey remains untested.

## Summary

- Executed test cases: see individual rows above (suite itself 34 individual tests; targeted cart/payment subset 13 tests).
- Passed: listed checks after remediation, including the full 34-test/247-assertion suite; failed: unsupported artisan alias and initial frontend smoke before artifact isolation. Post-isolation route smoke passed. PHPUnit isolation and catalog command behavior were verified; the historical catalog inconsistency was not independently reproduced.
- No live mutating API tests, browser automation, screenshot evidence, or device viewport checks were performed. PHPUnit isolation is verified by an effective DB guard and post-suite development/test DB row counts.
