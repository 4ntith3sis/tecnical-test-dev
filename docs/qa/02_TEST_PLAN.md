# Deskora — Test Plan

## Scope

Audit source/configuration and execute available automated checks; inspect route coverage and business logic; run safe live HTTP probes; assess deployment readiness. Business decisions remain unchanged: guest checkout, PostgreSQL, server-authoritative five-minute simulated payment, stock deduction only on successful payment, tracking token capability.

## Strategy and environment

- Local Docker Compose on 2026-12-10. Services were running: frontend, Laravel backend, scheduler, PostgreSQL 17.
- PHPUnit was initially misconfigured at runtime and booted against `deskora`. After the fix, the early bootstrap and TestCase guard enforce `testing/deskora_test`; post-suite row counts verified `deskora` was unaffected.
- Frontend checks ran in the existing frontend container.
- Live API checks were read-only: health, categories/products GET, unauthenticated admin GET, random invalid tracking token. No order, cart, inventory, or admin mutations were sent to the development database.
- Production build initially shared `.next` with live dev and was followed by missing-chunk errors. With explicit user authorization, Compose dev output was isolated to `.next-dev`, the frontend service recreated, and route smoke checks passed. Production artifact separation still needs release-pipeline verification.

## Tools

Docker Compose, `npm run typecheck`, `npm run build`, PHPUnit 11, Laravel `route:list`, `schedule:list`, Python standard-library HTTP client, PostgreSQL `psql` metadata query, container logs.

## Test coverage plan

1. Discovery: routes, pages, models/controllers/migrations, scripts, Docker/env.
2. Static/build: frontend types/build, PHP via PHPUnit/bootstrap, Laravel route/scheduler inspection.
3. API: safe public reads, auth denial, invalid tracking capability.
4. Existing feature tests: catalog/admin, guest cart/checkout, simulated payment, database, seeders.
5. Code review: validation, transaction boundaries, capability tokens, upload/storage, payment transitions, config.
6. Browser/responsive/accessibility and full live E2E: execute only with available browser automation and isolated fixture environment; otherwise record NOT TESTED.

## Limitations

- No browser automation or configured frontend unit/component suite is present.
- PHPUnit initially booted against the development DB despite its XML declaration. An early bootstrap now overrides the environment, the base TestCase enforces `testing/deskora_test`, and the complete suite plus post-run row counts verified development data remained intact.
- No separate temporary live integration stack was created; full E2E against active development data was intentionally not run.
- No production credentials, deployment, external gateway, or load test was used.
- The requested technical-test PDF is absent.
- Security testing was bounded and non-destructive; no fuzzing, concurrency/load attack, or external scanning was performed.
- Production Railway/Vercel environment variables, domains, CORS, TLS, scheduler and storage settings cannot be verified from this local environment.
