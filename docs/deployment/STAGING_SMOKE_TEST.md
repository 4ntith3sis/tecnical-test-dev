# Staging smoke test record

Status vocabulary: PASS requires observed evidence; BLOCKED means an external prerequisite is unavailable; NOT TESTED means not executed.

| Check | Status | Evidence / prerequisite |
|---|---|---|
| Vercel project configuration/repo link | PASS | `deskora-staging` connected to GitHub; root `frontend`, Next.js, build/install, Node 20.x verified in project settings |
| Vercel staging deployment and homepage | BLOCKED | No Railway staging API/domain; Vercel env vars intentionally unset and no deployment created |
| Railway staging project/environment | PASS | New `deskora-staging` project and explicit `staging` environment verified with CLI |
| Railway staging PostgreSQL service/volume | PARTIAL | `Postgres-BiiS` reports SUCCESS, one replica, volume READY (500 MB); app connection and empty-state SQL check not yet run |
| Railway API staging service | PARTIAL | `deskora-api` is connected to GitHub monorepo `main`; Dockerfile build configuration was attempted but build failed on stale Dockerfile/context. Corrected root-context Dockerfile is local; retry pending |
| Backend Docker image build and health | PASS local only | Locked dependency image built locally; required PHP extensions present and Laravel `/up` returned HTTP 200. No Railway deployment or DB connection used |
| Vercel build | PARTIAL local only | Local Next typecheck and production build passed; not a hosted build |
| Catalog/categories/product detail/category filtering/search | BLOCKED hosted | No staging API/frontend deployment |
| Cart/checkout/payment browser integration | NOT TESTED | No browser automation or hosted staging; backend isolated feature tests are not a browser smoke test |
| Admin login and protected route | BLOCKED hosted | No staging admin or deployed API; local feature tests cover backend auth |
| Railway API health/catalog endpoints | BLOCKED hosted | No Railway service/domain available |
| Staging PostgreSQL connectivity/migrations/seed | BLOCKED | No staging DB provisioned; no local/dev DB used as substitute |
| CORS/preflight from Vercel origin | BLOCKED | Exact staging origin unavailable; local config only contains localhost |
| Product image URL and persistence | BLOCKED | No persistent staging storage configured |
| Scheduler configured against staging DB | BLOCKED | No staging scheduler/service; local scheduler points at development DB |
| Error response with debug disabled | BLOCKED hosted | Local debug is enabled; hosted staging unavailable |

When staging exists, record timestamp, commit SHA and verified URLs (never credentials), then execute frontend pages `/`, `/products`, `/products/[slug]`, `/categories/[slug]`, `/cart`, `/checkout`, `/admin/login`; backend `/api/health`, `/api/categories`, `/api/products`, product detail, unauthenticated protected endpoint (401); DB migration/relationship integrity; CORS OPTIONS/actual requests; admin bearer login/me/logout; images; and scheduler configuration. Keep transaction E2E and real expiry fixtures for Phase 11/12.
