# Railway Laravel API staging setup

## Current deployability assessment

**Current status: deterministic image locally verified; Railway build retry required.** Railway project `deskora-staging` and explicit `staging` environment exist. `Postgres-BiiS` is RUNNING. Service `deskora-api` is connected to monorepo `main`. Railway picked up Dockerfile path from stale root config on the first configured build; logs showed Dockerfile still referenced legacy paths, which failed. Root-context Dockerfile paths have since been corrected and build passed locally for the repository root. Commit/push and a new Railway build are still required. Unused default-environment `Postgres` still reports one replica RUNNING. No migration or seed has run.

## Required deployment preparation

Configure the Railway service to the existing GitHub monorepo and branch, using Dockerfile path `backend/Dockerfile` (repository root build context). The Dockerfile uses root-relative COPY paths; verify it through a source deployment before provisioning runtime values. Keep the repository monorepo.

Use HTTPS ingress and Laravel `public/` as web document root. Do not expose repository root, `.env`, `storage` private files, or source/config files. Current container CMD uses `php artisan serve`; acceptable only as a staging smoke target pending review for hardened production use.

## Runtime variables (Railway secret manager)

Set values out-of-band; do not place credentials in repository/docs:

- `APP_NAME=Deskora`
- `APP_ENV=staging` only after verifying app/bootstrap logic for this environment
- `APP_DEBUG=false`
- `APP_KEY=<new staging-only Laravel key>`
- `APP_URL=https://<verified-staging-api-domain>`
- `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` from the dedicated staging Postgres service/reference
- `FRONTEND_URL=https://<verified-vercel-staging-origin>`
- `FILESYSTEM_DISK` per approved persistent storage choice
- `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` explicitly set after examining table/driver availability; avoid silently inheriting database defaults without required tables
- `DESKORA_ADMIN_EMAIL` and a unique admin password handled through a controlled provisioning procedure, not committed
- `LOW_STOCK_THRESHOLD` if required

Do not set `DB_URL` to development/production. Verify the resolved connection reports PostgreSQL and the expected staging database before running `php artisan migrate --force`. Never run `migrate:fresh` against staging. Seed only approved dummy catalog/admin data after confirming DB identity.

## Runtime verification

After the deterministic service is built and attached to staging Postgres: verify boot, HTTPS health endpoint, safe error handling with `APP_DEBUG=false`, public catalog APIs, unauthenticated admin 401, authorized admin bearer-token flow, storage write/read/delete in staging fixture, migration status, and scheduler process configuration. No such hosted checks have yet run.
