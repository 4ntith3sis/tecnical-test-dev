# Deskora — Bug Findings

Confirmed findings are separated from unverified code/config risks. No fixes were applied.

## Confirmed bugs

### QA-001 — Shared Next.js build/dev output caused missing-chunk runtime failures (mitigated, verified)

- **Severity:** MEDIUM (development runtime reliability); production impact unconfirmed.
- **Module:** Frontend runtime / build artifacts.
- **Evidence:** Initially `/` and `/products` returned 500 and frontend logs reported missing `./195.js` under `.next/server/webpack-runtime.js`. Inspection showed development server and production build shared `.next`. After setting Compose dev `NEXT_DIST_DIR=.next-dev`, moving the named dev volume to `/app/.next-dev`, and recreating frontend, `/`, `/products`, and `/admin/login` returned 200. The API still returned 8 seeded demo products.
- **Reproduction before mitigation:** Run production build while dev server uses shared `.next`, then request storefront paths; the initial observed logs showed missing chunks. Follow-up reproduction is not repeated after mitigation.
- **Expected:** Dev and production build artifacts remain isolated; page routes render successfully.
- **Actual:** Shared output yielded runtime missing-chunk failures; isolation resolved the observed failures in follow-up smoke checks.
- **Impact:** Local storefront pages were unavailable until config isolation and service recreation.
- **Disposition:** Mitigation applied in `compose.yaml`; confirmed only in local Compose, production build/deployment pipeline still needs isolated artifact review.

## Potential risks — not confirmed as exploitable bugs

### QA-004 — PHPUnit test environment was not overriding Compose runtime variables (fixed and verified)

- **Severity:** HIGH (development data loss; test isolation failure). **Resolved locally with test bootstrap and hard guard.**
- **Module:** Test configuration / database.
- **Evidence:** Before fix, after running only `./vendor/bin/phpunit --filter=EnsureDemoCatalogTest`, PostgreSQL database `deskora` reported 0 products; Laravel bootstrap reported environment `local`, database `deskora`. After adding early test bootstrap and effective database guard, payment suite passed (5 tests/55 assertions), then full suite passed (34 tests/243 assertions). Post-suite counts: `deskora` has 8 products/4 categories; `deskora_test` remains empty.
- **Impact:** Running tests may erase all development database records; demo catalog disappeared repeatedly during QA.
- **Expected:** PHPUnit connects only to `deskora_test` and leaves `deskora` untouched.
- **Actual before fix:** `RefreshDatabase` migrated development `deskora`. **After fix:** tests are confined to `deskora_test`; post-suite dev counts remained unchanged.
- **Fix applied:** PHPUnit bootstrap sets variables before Laravel; base TestCase rejects any non-testing/non-`deskora_test` environment; test APP_KEY corrected to valid 32-byte key. Keep a separate DB role for CI.

### QA-005 — Demo catalog restore lacked concurrent-startup protection (mitigated; intermittent symptom not reproduced)

- **Severity:** HIGH (catalog availability/data integrity concern).
- **Module:** Demo catalog seeding/startup.
- **Evidence:** Earlier QA observed inconsistent catalog counts after startup/command runs; cause was not confirmed. The command is now transactional, locks PostgreSQL `products` while checking/seeding, and prints explicit outcome. Feature test passed (8 assertions); full suite passed (34 tests/247 assertions). Repeated command reported existing products left unchanged; post-suite counts were `deskora` 8/4 and `deskora_test` 0/0.
- **Impact:** Concurrent startup seeding race is addressed for PostgreSQL, but the historical intermittent observation has not been independently reproduced or conclusively root-caused.
- **Disposition:** Mitigated locally; two backend-only restart cycles preserved the 8/4 catalog and health endpoint. Continue monitoring repeated startup/restart behavior in a fresh isolated environment; historical symptom is not conclusively root-caused.

### QA-R01 — Development credentials/key/debug values must not reach production

- **Severity:** HIGH if reused in production; not an observed production deployment.
- `compose.yaml` defaults APP_DEBUG to true and supplies fixed development APP_KEY/admin password fallbacks. Ensure production environment overrides them and no seed/default-admin behavior runs in production.

### QA-R02 — Arbitrary external image URL acceptance may allow tracking or content substitution

- **Severity:** LOW/MEDIUM depending on policy; exploit not tested.
- Product image URL validation permits HTTPS Unsplash hostnames. Remote media can change or be unavailable; no attribution/availability validation was tested.

### QA-R03 — Runtime source overlay and dependency resolution are difficult to audit reproducibly

- **Severity:** MEDIUM maintainability/supply-chain risk.
- Entrypoint runs `composer update` on first initialization and copies foundation files into generated Laravel files. Exact clean-build reproducibility was not tested.

## No confirmed critical transaction/security defect from executed evidence

This statement is limited to the executed suite and safe probes; it is not a complete security certification. Full live concurrency and end-to-end payment tests remain unexecuted.
