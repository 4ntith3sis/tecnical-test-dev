# Deskora — Security QA

Testing was non-destructive and local. No credentials, live tokens, or customer data are reproduced here.

## Executed checks

| Check | Evidence | Result |
|---|---|---|
| Unauthenticated admin API | GET `/api/admin/dashboard` returned 401 | PASS for this route |
| Random tracking capability | GET tracking endpoint with malformed/random token returned 404 | PASS; no order data disclosed |
| Admin login throttle | Route definition has `throttle:10,1` | Static review only, not rate-limit test |
| Payment confirmation throttle | Route definition has `throttle:10,1` | Static review only |
| Password hashing | Admin controller uses `Hash::check`; tests include auth cases | Static + suite, no password disclosure |
| Tracking capability storage | Order stores token hash and encrypted ciphertext; tracking lookup hashes submitted token | Static review |
| Checkout price authority | Checkout reloads current DB prices, calculates subtotal server-side | Static review |
| Payment inventory protection | Payment confirmation transaction locks order/payment/inventory; checks sufficiency before deductions | Static review; concurrency not executed |
| File upload security | Controller validates image extensions/MIME/size by Laravel rules | Static review; malicious/polyglot upload not tested |

## Findings / considerations

- `OrderTrackingController` returns only order number, order status, totals, item snapshots and status history (static review); it does not return full address/contact in the inspected response.
- Payment endpoints authorize using order ID plus 64-hex tracking token (cookie/header), and tracking API requires matching token hash. Random-token live request returned 404.
- Admin endpoints use `auth:sanctum`; no public admin registration route was present in the 38-route list.
- CORS configuration, production cookie flags, allowed origins and cross-site deployment behavior need production-domain verification. Local HTTP development intentionally has secure cookie false; production cookie logic is conditional in controller.
- CSRF behavior depends on bearer-token API usage and deployment choices; state-changing APIs are not session-authenticated in the inspected frontend flow. Full CSRF/browser-origin tests were not run.
- XSS, SQL injection payloads, mass-assignment abuse, IDOR across real orders/carts, upload traversal, brute-force throttling, and token expiry/revocation were not comprehensively exercised. No positive result should be inferred.
- Fixed development key/password/debug defaults in Compose are unsafe if reused outside local development (QA-R01).

## Security verdict

No confirmed unauthorized data disclosure was reproduced in the limited probes. Security QA is incomplete and production security is **NOT CERTIFIED** pending isolated adversarial tests and production configuration review.

## Test-environment safety finding

Initially PHPUnit booted with `local/deskora` despite XML declaring `deskora_test`. An early test bootstrap and base TestCase guard were added. The full suite then passed, and post-suite PostgreSQL checks showed `deskora` retained 8 products/4 categories while `deskora_test` remained empty. Keep the guard and use a separate test DB role in CI. Catalog initialization also uses a transaction and PostgreSQL table lock to serialize concurrent startup seeding. See QA-004/QA-005.
