# Deskora staging architecture

## Status

**Deployment: PARTIALLY PREPARED / BLOCKED.** Vercel project `deskora-staging` is connected to GitHub. Railway project `deskora-staging`, environment `staging`, and PostgreSQL service `Postgres-BiiS` are provisioned; service reports SUCCESS, one replica, volume READY. No Railway API service/domain, migration or seed exists. A separate Postgres resource exists in the new project's default `production` environment and must not be used for staging. No external production project/environment was changed.

## Intended topology

```text
Customer browser
  -> Vercel Next.js project (Root Directory: frontend)
  -> Railway Laravel API service (Root Directory: backend)
  -> dedicated Railway PostgreSQL staging database
```

Use a dedicated staging Railway project/environment and a PostgreSQL instance created specifically for Deskora staging. Do not attach existing development or production databases. Use a Vercel Preview/staging environment and set its public API URL to the staging API only. Do not use `INTERNAL_API_URL` unless the deployed Next.js server actually makes server-side API calls; if set, it must also point to staging.

## Audited local facts (not hosted verification)

- Frontend: Next.js 15.5.9, React 19.1.1, Node package manifest; scripts `npm run build`, `npm run start`, `npm run typecheck`; latest local typecheck and production build passed.
- API URL usage: browser/client code uses `NEXT_PUBLIC_API_URL`; server catalog code prefers `INTERNAL_API_URL`, then public URL. Local fallbacks point to localhost and must not be relied on in Vercel.
- Admin auth: Sanctum personal access token sent as Bearer and stored in browser `sessionStorage`; this is not cookie-based SPA auth. Guest cart still sends credentials/cookie options. Preserve this split and verify cross-origin cookie behavior in Phase 11.
- Laravel: composer manifest requires PHP `^8.2`, Laravel `^12`, Sanctum `^4`; `backend/composer.lock` exists. The Dockerfile is development-oriented and entrypoint copies foundation files and runs `composer update` at first initialization; it is not an audited deterministic Railway production image.
- Database: PostgreSQL-only app config; migrations contain PostgreSQL-specific checks, partial/expression indexes and UUID casts. Use compatible managed PostgreSQL and verify all migrations on the empty staging database only.
- Scheduler: `payments:expire` every minute with `withoutOverlapping`; staging scheduler must use the same staging API code and staging DB variables. Never point it at Compose development DB.
- Storage: local `public` disk is rooted in Laravel `storage/app/public`, URL based on `APP_URL` plus `/storage`. Local Compose mounts persistence, but Railway persistence/public serving is not configured or proven. Do not upload test media until a persistent volume or object storage path is chosen and verified.
- Current local environment is still `APP_ENV=local`, debug enabled, CORS localhost-only. This is evidence of local config, not a staging configuration.

## Network and separation guardrails

1. Keep staging DB credentials unique and only in Railway secret variables/references.
2. Allow the API to connect only to its attached staging PostgreSQL service; do not copy local `.env` values.
3. Keep `APP_DEBUG=false`, a newly generated staging-only `APP_KEY`, and HTTPS `APP_URL`.
4. Configure CORS with the exact Vercel staging origin; do not use `*` with credentials.
5. Deploy staging first; no production project/service/database is in scope for this phase.

## Acceptance state

Vercel settings and Railway project/environment/Postgres foundation are prepared. Hosted deployments, app-to-DB verification, migrations, seeding, CORS, images, and scheduler remain BLOCKED pending deterministic API runtime and verification using `STAGING_DEPLOYMENT_REPORT.md` and `STAGING_SMOKE_TEST.md`.
