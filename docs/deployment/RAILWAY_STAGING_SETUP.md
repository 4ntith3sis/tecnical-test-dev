# Railway Laravel API staging setup

## Current deployability assessment

Railway project/service access was unavailable; no service was created. `backend/Dockerfile` is explicitly development-oriented: PHP CLI, `artisan serve`, generated Laravel overlay, startup `composer update`, and foundation source copying from `backend/foundation`. Do **not** treat it as a production-ready deterministic image without resolving that build architecture. Although `backend/composer.lock` exists, the current entrypoint deletes it and updates dependencies on first initialization.

## Required deployment preparation

Before connecting Railway, reconcile deployment source layout: the checked-in implementation is split between `backend/foundation` and runtime overlay files copied by `docker-entrypoint.sh`. Produce a deterministic build from the committed source and `composer.lock`; avoid generating app source or changing dependencies on service startup. Keep the repository monorepo. A Railway Dockerfile/root directory strategy must account for `backend/Dockerfile` context and all foundation files; verify from a clean build.

Use HTTPS ingress and Laravel `public/` as web document root. Do not expose repository root, `.env`, `storage` private files, or source/config files. The existing Docker CMD is `php artisan serve`; this is for local development and is not accepted as a hardened production web server setup without platform review.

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
