# Deskora — Test Cases

Status vocabulary: PASS (executed and met expected result), FAIL (executed and failed), BLOCKED (dependency/environment prevents execution), NOT TESTED (not executed). Detailed actual evidence is in `04_TEST_EXECUTION_REPORT.md`.

| ID | Module | Scenario / expected result | Status |
|---|---|---|---|
| QA-T01 | Frontend | TypeScript typecheck completes without errors | PASS |
| QA-T02 | Frontend | Next production build completes | PASS |
| QA-T03 | Backend | Full PHPUnit suite with effective test DB guard | PASS (34 tests/247 assertions; dev DB unchanged) |
| QA-T04 | API | Health endpoint returns healthy | PASS |
| QA-T05 | API | Public categories/products respond with valid paginated envelope | PASS (8 products after restoration) |
| QA-T06 | Security | Admin dashboard rejects unauthenticated request | PASS (401) |
| QA-T07 | Security | Random tracking capability does not reveal an order | PASS (404) |
| QA-T08 | Integration | Homepage and catalog HTTP routes render | Initial FAIL (500), mitigated |
| QA-T08R | Integration | Recheck homepage/catalog/admin login after dev/build artifact isolation | PASS (HTTP 200 each) |
| QA-T23 | Catalog | Restore demo catalog only when active product catalog is empty | PASS (8 products, 4 categories) |
| QA-T09 | Cart | Add, duplicate-add, update, remove, guest isolation, persistence | PASS backend feature E2E (covered by 13 tests/117 assertions); browser not tested |
| QA-T10 | Checkout | Valid checkout snapshots customer/items, idempotent retry, cart handling | PASS backend feature E2E; browser not tested |
| QA-T11 | Payment | Deadline expiry, repeat confirmation, stock deduction atomicity/rollback | PASS backend feature E2E; browser not tested |
| QA-T12 | Payment | Scheduler expires pending payment and cancels order | PARTIAL: scheduler registered; one-off command against empty isolated test DB returned 0; real scheduler timing and due-order transition not executed because scheduler service targets dev DB |
| QA-T13 | Product | Admin CRUD, image upload/URL, invalid upload and stock | NOT TESTED live; catalog management feature tests executed as part of suite |
| QA-T14 | Category | Admin CRUD, generated/stable slug, filtering | NOT TESTED live; catalog management feature tests executed as part of suite |
| QA-T15 | Order/admin | Admin allowed transitions, forbidden manual paid transition | NOT TESTED live; static review only |
| QA-T16 | Database | PostgreSQL DB isolation, migration/feature suite | PASS after bootstrap/guard; dev DB remained 8 products/4 categories |
| QA-T17 | Responsive | 1440/1024/768/390/375 viewport layouts and overflow | NOT TESTED |
| QA-T18 | Accessibility | keyboard, labels, focus, contrast, alt text | NOT TESTED systematically |
| QA-T19 | Security | SQLi/XSS/CSRF/IDOR/rate-limit/upload abuse tests | NOT TESTED comprehensively |
| QA-T20 | Deployment | Railway/Vercel build, CORS, TLS, storage, scheduler | BLOCKED: no deployment environment/config |
| QA-T21 | Documentation | Map Study Case PDF requirements to implementation | BLOCKED: PDF not present |
| QA-T22 | Runtime | Laravel route table and expiry scheduler registration | PASS |
| QA-T24 | Responsive/accessibility | Browser viewport and axe/keyboard checks | BLOCKED: browser automation and axe dependencies absent |

The full automated suite includes 34 tests / 243 assertions. It is not equivalent to complete UI/E2E coverage.
