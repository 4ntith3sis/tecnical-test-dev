# Deskora — Deployment Readiness (Vercel + Railway + PostgreSQL)

**Verdict: STAGING PREVIEW DEPLOYED; FUNCTIONAL DEMO BLOCKED BY DB AUTH.** Public Vercel Preview responds 200 and Railway API `/api/health` responds 200. However, catalog/admin endpoints return 500 because Railway API to staging Postgres authentication fails. Staging DB was verified empty; no migrations or seeds completed. Runtime storage, exact CORS/cookie behavior, scheduler and hosted browser QA remain unverified. No production application deployment was performed. Phase 10 setup guides/report: `docs/deployment/`.

## Target mapping

- Frontend: Vercel (Next.js App Router).
- API: Railway (Laravel/PHP container or supported PHP runtime).
- Database: PostgreSQL, preferably managed and provisioned for Deskora only.

## Readiness checklist

| Area | Audit result |
|---|---|
| Frontend build compatibility | Latest typecheck and Next production build passed (26 routes). Local Compose separates `.next-dev` from build output. Vercel environment variables, build output and API connectivity not tested. |
| Backend build/runtime | Local Docker dev service runs; it uses `artisan serve` and startup foundation copying/`composer update`; a deterministic production image/start command was not verified. |
| Database | PostgreSQL 17 configured locally. Railway DB networking, migrations, backups, connection limits and SSL not tested. |
| API URL | Frontend supports `INTERNAL_API_URL` and `NEXT_PUBLIC_API_URL`; production values and browser/server request paths must be set and verified. |
| CORS | Local config only allows localhost origins; production frontend origin/domain allowlist not configured/verified. |
| Secrets | Replace all development keys/passwords; use Railway/Vercel secret stores. Local app reports `APP_ENV=local`, debug enabled, and Compose has dev fallbacks. |
| Storage | Local Compose uses named volume. Railway filesystem persistence and image URL delivery/object storage are not configured/verified. |
| Scheduler | `payments:expire` is registered every minute; one-off command against empty `deskora_test` succeeded. Local scheduler service targets development `deskora`, so a due-payment transition and real timing were deliberately not exercised. Production scheduler must be deployed and monitored. |
| Queue | Current config uses sync queue locally. No queue workers required by observed payment expiry; verify if future jobs are introduced. |
| Logging | Local stderr configured; production retention, redaction, alerting and exception monitoring not verified. |
| Admin bootstrap | Ensure development admin creation/default password does not execute in production; establish secure one-time admin provisioning. |
| Payment/order E2E | Isolated backend feature E2E passed for guest cart, checkout, paid/expired/insufficient-stock paths (13 tests/117 assertions); browser UI journey, production-like integration and race tests remain unverified. |

## Required before deployment

1. Verify artifact isolation in CI/Vercel and ensure it does not depend on Compose-only settings.
2. Observe catalog seed/bootstrap behavior over repeated restarts in an isolated environment; two backend-only local restarts preserved 8 products/4 categories, but historical intermittent behavior is not conclusively root-caused (QA-005).
3. Build a deterministic Laravel production artifact from locked dependencies; avoid startup dependency mutation/source overlay.
4. Provision Deskora-only PostgreSQL and test migrations/backups/connectivity.
5. Configure Vercel API URL(s), Railway CORS origins, TLS, secure cookies, APP_KEY, non-debug mode and unique secrets.
6. Configure persistent/object storage for product uploads and verify image delivery.
7. Deploy and verify the payment-expiry scheduler, logs/alerts and backup/restore process.
8. Run isolated full E2E purchase, expiration, insufficient-stock and admin scenarios, plus security and responsive checks.

No release readiness claim can be made until those gates pass. Current state remains **NOT READY**; this workspace has no verified production domain/credentials, browser automation is absent, and local production security settings are not configured.
