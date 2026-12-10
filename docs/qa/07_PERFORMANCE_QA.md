# Deskora — Performance & Reliability QA

## Measurements actually performed

- Next.js production build completed successfully; build output reported shared First Load JS of about 102 kB, and per-route First Load JS around 102–115 kB. These are build report figures, not a browser network/Lighthouse measurement.
- A handful of local API GET probes returned promptly enough for the standard HTTP client timeout, but no timed benchmark was captured; no latency claims are made.
- PostgreSQL was healthy according to Compose health status.
- Existing feature tests completed in about 3.2 seconds (34 tests, 243 assertions); this is test runtime, not application performance.

## Not tested

- Core Web Vitals, image transfer/lazy loading, bundle analysis, browser memory, API request count, real-world page timing.
- Backend query plans, N+1 profiling, slow query logging, index effectiveness, database connection saturation.
- Load/concurrency/stress tests (intentionally omitted to avoid harming dev service/data).
- Failure injection for unavailable DB/backend, retries, or partial transaction rollback against a live stack.
- Railway/Vercel cold starts or scheduler reliability.

## Reliability observation

Development frontend returned 500 with a missing `.next/server` chunk after build execution. Compose dev output has since been isolated to `.next-dev` and storefront smoke routes returned 200 (QA-001). This is a reliability mitigation, not a performance benchmark. API health remained 200.

## Recommendations

1. Run browser-level Lighthouse/Web Vitals on an isolated production build.
2. Add query profiling for catalog, cart serialization, admin orders/dashboard and payment operations using production-like seeded PostgreSQL.
3. Test scheduler expiry and concurrent payment confirmation with isolated test DB/processes.
4. Separate immutable production build artifacts from live development artifacts and deploy persistent/object storage for product images.
