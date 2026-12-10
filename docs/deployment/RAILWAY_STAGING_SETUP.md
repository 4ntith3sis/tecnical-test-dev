# Railway Laravel API staging setup

## Current deployability assessment

**Current status: Railway API staging deployed and healthy, but catalog is blocked by DB authentication.** Railway project `deskora-staging` and explicit `staging` environment exist. `Postgres-BiiS` runs in staging and the API has a public HTTPS domain. `/api/health` responds 200, while catalog calls fail because the database password currently used by the API does not authenticate to Postgres. The DB was confirmed empty through a staging-only SSH tunnel. No migration/seed succeeded. Do not add migration to the API start command; restore API health-only start after troubleshooting. No production app deployment was made.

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

API boot and HTTPS health were verified. Catalog/admin DB operations remain blocked by password authentication. Once verified, run migration and approved seed manually, then test public catalog, admin login/token, upload fixture and scheduler. Do not run schema migration from the web server start command.
