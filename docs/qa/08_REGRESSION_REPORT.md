# Deskora — Regression Report

Regression baseline date: 2026-12-10.

## Verified

- Backend suite: 34 tests / 247 assertions passed after early test-environment bootstrap, effective DB guard, and catalog command hardening. Post-suite counts confirmed development `deskora` retained 8 products/4 categories and `deskora_test` remained empty.
- Frontend TypeScript check passed.
- Next.js optimized production build passed and enumerated storefront/customer/admin routes.
- Runtime API health/catalog reads returned valid JSON; unauthenticated admin access returned 401; random tracking token returned 404.
- Laravel route table and payment expiry scheduler registration were inspected successfully.

## Failed / noteworthy

- Initial runtime frontend `/` and `/products` returned 500 with missing Next chunk. After isolating dev output to `.next-dev` and recreating frontend, `/`, `/products`, `/admin/login` returned 200.
- Runtime catalog initially empty. After explicit user authorization, empty-only catalog restoration produced 8 products and 4 categories; subsequent API read confirmed 8 products.
- `php artisan test` is not available; direct PHPUnit invocation is the supported observed path.
- PHPUnit previously booted against development DB and cleared it; QA-004 records the root cause and local remediation. Keep the guard in place and configure a dedicated test DB role in CI.
- QA-005's possible concurrent-startup race is mitigated with a PostgreSQL lock and transaction; historical intermittent behavior was not independently reproduced.
- Targeted isolated guest cart/checkout/payment suite passed: 13 tests/117 assertions. Development DB remained at 8 products/4 categories and 0 orders/0 carts. This does not substitute for browser UI E2E or real scheduler timing.
- Scheduler is listed every minute and one-off expiry command against empty `deskora_test` returned 0; the scheduler container points at dev DB, so no due payment was created or expired live. Browser automation tools were absent in containers.

## Not covered in regression

- Full browser workflows, cart-cookie persistence across browser restarts, purchase/payment/expiry using isolated integration stack, concurrent stock deduction, all admin CRUD screens, all viewport sizes, assistive technology, production CORS and object storage.

## Regression conclusion

Automated backend and compile/build baselines are green, and basic storefront routes pass after dev artifact isolation. Integration/UI regression remains incomplete; execute full E2E in an isolated runtime before considering release.
