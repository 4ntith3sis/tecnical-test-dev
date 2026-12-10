# Vercel staging setup

## Project settings

### Configured on 2026-12-10 (verified through Vercel CLI)

- Project: `deskora-staging` (new project, not an existing project).
- Git repository: `https://github.com/4ntith3sis/tecnical-test-dev` connected.
- Framework: Next.js.
- Root Directory: `frontend`.
- Build command: `npm run build`.
- Install command: `npm install`.
- Output: Next.js default.
- Node.js: `20.x`.
- Environment variables: none configured.
- Latest public Preview deployment READY: `https://deskora-staging-dml5fsyo4-4nt.vercel.app`.
- Preview build receives `NEXT_PUBLIC_API_URL` and `INTERNAL_API_URL` pointing to the Railway staging API. SSO deployment protection was disabled for the staging demo after explicit approval; production deployment was not created.

Vercel preview responds HTTP 200. Its HTML currently renders a catalog-unavailable fallback because staging catalog endpoints return HTTP 500 until the DB migration/seed completes.

- Keep the existing GitHub monorepo; do not split repositories. The new Vercel project is already connected to it.
- Framework preset: Next.js.
- Root Directory: `frontend`.
- Build command: `npm run build` (manifest script selects `.next` for production build).
- Install command: use the detected package manager and its lockfile when available. **Blocker:** frontend currently has `package.json` but no npm/yarn/pnpm lockfile was found in the project audit. Choose and commit a lockfile before relying on reproducible Vercel installs; do not silently run a dependency-updating install in CI.
- Output Directory: leave the Next.js default (do not override `.next`).
- Node.js: choose a Vercel-supported LTS compatible with Next 15.5.9 (Node 20 LTS is a conservative target); verify in build logs.

## Staging environment variables

Set only in Vercel staging/Preview environment:

| Variable | Value guidance |
|---|---|
| `NEXT_PUBLIC_API_URL` | `https://deskora-api-staging.up.railway.app/api`; public, not a secret |
| `INTERNAL_API_URL` | `https://deskora-api-staging.up.railway.app/api` |
| `NEXT_PUBLIC_SITE_URL` | Verified Vercel staging URL, no trailing slash |

Do not set DB credentials, `APP_KEY`, Railway tokens, or other secrets in any `NEXT_PUBLIC_*` variable. Do not set production API URL for Preview deployments.

## Image and runtime notes

`next.config.ts` currently permits only `http://localhost:8000/storage/**` as remote image pattern. This does not allow a hosted HTTPS Railway/custom API image URL if optimization is used. Current product visual component uses `unoptimized`, but admin/media usage should be verified in browser. Before hosted staging media QA, audit actual returned image URLs and either configure exact staging hostname or document that `unoptimized` is intentional; never whitelist arbitrary hosts.

Confirm public catalog server requests use correct reachable API URL. Cart/payment browser requests require `NEXT_PUBLIC_API_URL`. Admin API uses bearer-token flow; validate login and logout against staging. A build success does not prove API connectivity.

## Deploy and smoke

Preview deployment is ready at `https://deskora-staging-dml5fsyo4-4nt.vercel.app`. API health works, but catalog and admin requests remain blocked until staging DB migration and seed complete. Record a new deployment URL/SHA after README and `next.config.ts` changes are committed; run every frontend row in `STAGING_SMOKE_TEST.md`.
