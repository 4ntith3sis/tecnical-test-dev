# Vercel staging setup

## Project settings

- Import the existing GitHub monorepo; do not split repositories.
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
| `NEXT_PUBLIC_API_URL` | `https://<verified-staging-api-domain>/api`; public, not a secret |
| `INTERNAL_API_URL` | Optional; set to same staging API `/api` URL only if server-rendered code requires it and public reachability is appropriate |
| `NEXT_PUBLIC_SITE_URL` | Verified Vercel staging URL, no trailing slash |

Do not set DB credentials, `APP_KEY`, Railway tokens, or other secrets in any `NEXT_PUBLIC_*` variable. Do not set production API URL for Preview deployments.

## Image and runtime notes

`next.config.ts` currently permits only `http://localhost:8000/storage/**` as remote image pattern. This does not allow a hosted HTTPS Railway/custom API image URL if optimization is used. Current product visual component uses `unoptimized`, but admin/media usage should be verified in browser. Before hosted staging media QA, audit actual returned image URLs and either configure exact staging hostname or document that `unoptimized` is intentional; never whitelist arbitrary hosts.

Confirm public catalog server requests use correct reachable API URL. Cart/payment browser requests require `NEXT_PUBLIC_API_URL`. Admin API uses bearer-token flow; validate login and logout against staging. A build success does not prove API connectivity.

## Deploy and smoke

Deploy only after a verified staging API URL exists. Record deployment URL and commit SHA; run every frontend row in `STAGING_SMOKE_TEST.md`. No Vercel project/deployment was available in this run.
