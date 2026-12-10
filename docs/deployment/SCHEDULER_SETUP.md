# Railway staging scheduler setup

The application registers `payments:expire` every minute with `withoutOverlapping()` in `backend/foundation/routes/console.php`. The command expires due simulated payments through the payment controller. Local scheduled service currently runs with development environment/database and must never be copied as-is to staging.

## Staging configuration

Create exactly one Railway scheduled job or one scheduler service for the staging environment, using the same immutable backend image/commit and the same staging-only DB variables as API. If using a continuously running scheduler service, command is `php artisan schedule:work`; otherwise use the platform's once-per-minute scheduled invocation of `php artisan schedule:run`. Do not configure both. Ensure the process has access to Laravel writable cache/storage paths for overlap locks and logs, and uses UTC or explicitly documented application timezone.

Before enabling it, verify the scheduler's resolved environment is staging, DB driver is PostgreSQL, and effective database is the dedicated staging DB. Run `php artisan schedule:list` for registration evidence. Phase 10 verifies configuration only; behavior with a due payment is Phase 11/12 and must use a disposable staging fixture. Record job identity, schedule, last execution, exit status and logs without secrets. Alert on failures and ensure only one scheduler executes for that environment.

No Railway scheduler has been configured. Local scheduler was deliberately not run because it targets development `deskora`.
