# Phase 10 — Staging deployment report

Date: 2026-12-10. No secrets or credentials are included.

## A. Deployment summary

| Component | Status | Evidence |
|---|---|---|
| Vercel project preparation | PASS | New `deskora-staging` project created; Next.js, root `frontend`, `npm run build`, `npm install`, Node 20.x, Next default output; GitHub repo connected |
| Vercel frontend deployment | BLOCKED | No `NEXT_PUBLIC_API_URL` because Railway staging API/domain does not exist yet; no deployment created |
| Railway CLI setup | PASS | Railway CLI 5.80.0 installed; `railway whoami` authenticated |
| Railway staging project/environment | PASS | New project `deskora-staging`, explicit environment `staging` |
| Railway Laravel API staging | PARTIAL | GitHub source connected, `railway.json` selects root-context `backend/Dockerfile`; first configured build revealed stale root railway.json / wrong context and failed. Corrected Dockerfile paths and rebuild pending |
| Dedicated PostgreSQL staging | PARTIAL | `Postgres-BiiS` in staging reports SUCCESS, one replica and READY 500 MB volume; app connection and empty state not queried |
| Storage | BLOCKED | Railway persistence/object storage not provisioned or tested |
| Scheduler | BLOCKED | App schedule audited, but no staging scheduled job; local job targets development DB |
| Production impact | NONE | No production deployment/access/change performed |

## B. Service information

- Railway project: `deskora-staging` (`1c512bd1-20b9-44d6-8e1c-100419fed36a`), environment `staging` (`a54038d2-9568-4494-ba48-335a2057e67d`).
- Staging PostgreSQL service: `Postgres-BiiS` (`2892869e-30fc-4d14-934a-486954c678e8`), deployment reports SUCCESS; one replica, 500 MB volume READY.
- A separate `Postgres` service was provisioned in the project's default `production` environment before the explicit staging environment existed. It is not to be used by staging; review/stop it in Railway after confirming the environment/service identity. No credentials or connection values are recorded here.
- No API service/domain, Vercel deployment URL, or staging frontend URL exists yet; none is claimed.

## C. Configuration summary (audited, not installed on hosts)

- Target roots: Vercel `frontend`; Railway service uses monorepo GitHub source, repo root build context, and Dockerfile path `backend/Dockerfile` (Dockerfile paths are relative to repo root; build context adjustment must be verified).
- Frontend: Next.js 15.5.9; `npm run build`; Next default output; latest local typecheck and build passed, 26 routes generated.
- API configuration: client/browser uses `NEXT_PUBLIC_API_URL`; server catalog uses `INTERNAL_API_URL` then public URL. No staging URL supplied. Laravel `/up` is framework HTML health; API JSON endpoint is `/api/health` after DB-independent app boot.
- Backend: Composer requires PHP ^8.2 / Laravel ^12 / Sanctum ^4; PostgreSQL-only configuration; lockfile present. Revised Dockerfile installs locked dependencies at build and copies foundation source; local Docker build and `/up` smoke passed. No remote deployment, full endpoint tests, or production hardening verified.
- CORS: current local config defaults to localhost and `FRONTEND_URL`; exact staging origin unavailable.
- Authentication: admin uses Sanctum Bearer tokens; guest/cart requests use credentialed fetch. Cross-origin guest-cookie behavior requires hosted browser verification.
- DB: no staging connection made; PostgreSQL 17 local only.
- Scheduler: every minute + without-overlap registration; no staging job configured.

## D. Smoke test results

See `STAGING_SMOKE_TEST.md`. Only local frontend typecheck/build and prior isolated backend tests are evidenced. No hosted smoke test is PASS.

## E. Remaining blockers

1. Commit/push corrected root-context Dockerfile and Railway config. Confirm `railway.json` is present in the deployed commit, then verify build uses it and succeeds in `staging` only.
2. Verify `Postgres-BiiS` is the intended empty staging DB; configure only its private service reference and do not expose credentials.
3. Choose frontend package manager and commit its lockfile for reproducible Vercel installation.
4. Set staging-only secrets/origins and verify `APP_ENV=staging`, `APP_DEBUG=false`, fresh staging-only APP_KEY, PostgreSQL identity, exact CORS origin, HTTPS.
5. Decide persistent/object storage; validate public image delivery and frontend image handling for HTTPS host.
6. Run safe migrations and dummy seeding only after staging DB identity is independently confirmed; add a single scheduler only after checks.
7. Deploy Vercel with `NEXT_PUBLIC_API_URL` pointing to verified staging API.
8. Add browser automation and run hosted functional/responsive/accessibility smoke; verify CORS/cookie and admin Bearer flows.

## F. Final verdict

**STAGING DEPLOYMENT BLOCKED (platform foundation partly provisioned).** Vercel is configured but not deployed. Railway project/environment, dedicated staging Postgres, and API service are provisioned. Railway GitHub connection works, but initial build used stale configuration and failed at Docker context paths. Corrected repo-root Dockerfile/config changes are local and need commit/push/rebuild. API domain, DB verification, migrations/seeds, storage, scheduler and hosted smoke remain blocked. The redundant default-environment Postgres still reports one replica RUNNING. No external production environment was changed.

## G. Next recommendation

Resolve blockers 1–7, including review/stopping the redundant default-environment Postgres, then deploy and complete this Phase 10 smoke checklist. Only after hosted staging evidence is recorded should the team begin **PHASE 11 — STAGING FUNCTIONAL & BROWSER QA**.
