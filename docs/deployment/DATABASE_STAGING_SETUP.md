# PostgreSQL staging database setup

## Provisioning

Create a new PostgreSQL service/database within a dedicated Deskora staging Railway project/environment. Do not reuse local Compose `deskora`, `deskora_test`, or any existing project/production DB. Use a unique database user/password, least privileges necessary for migrations/runtime, private service networking, TLS/platform-provided secure connection, backups/retention appropriate for staging, and no imported customer data.

The app uses PostgreSQL-specific SQL (including expression/partial indexes, check constraints and UUID operations). The local Compose baseline is PostgreSQL 17.6; use PostgreSQL 17-compatible managed service unless a clean staging migration run proves another supported version.

## Safe migration procedure

1. Provision a new, empty staging DB and capture its provider/project/service identity (not credentials).
2. Set Railway staging variables from the attached staging Postgres service reference.
3. In the backend staging service, verify `DB_CONNECTION=pgsql`, effective host/database identity and PostgreSQL server version using a read-only query; do not print password/URL.
4. Verify expected DB has no application tables/data and is not development or production.
5. Run `php artisan migrate --force`; do not use `migrate:fresh`.
6. Run `php artisan migrate:status`; inspect tables, constraints, indexes and foreign keys.
7. Seed explicitly approved demo content/admin with a unique staging-only password. Inspect `DatabaseSeeder` behavior before use; it invokes demo seeder and updates/creates an admin from environment variables.
8. Verify category/product/inventory relationship counts and health/API reads.

No hosted staging DB has been provisioned or migrated in this run. Do not infer migration success from local PHPUnit.
