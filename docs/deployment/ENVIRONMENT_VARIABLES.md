# Staging environment variable inventory

Values below are names and guidance only. Store secrets only in Vercel/Railway secret settings. Never commit staging values or reuse production/development credentials.

## Vercel Preview/staging

| Name | Secret? | Required/use |
|---|---:|---|
| `NEXT_PUBLIC_API_URL` | No | Required browser API base, staging HTTPS URL ending `/api` |
| `INTERNAL_API_URL` | No | Optional server-side API base; same staging API URL where needed |
| `NEXT_PUBLIC_SITE_URL` | No | Staging canonical URL |

## Railway API staging

| Name | Secret? | Guidance |
|---|---:|---|
| `APP_NAME` | No | Deskora |
| `APP_ENV` | No | `staging`, after verifying Laravel config/cache handling |
| `APP_DEBUG` | No | `false` |
| `APP_KEY` | Yes | Generate a fresh staging-only key using secure Laravel mechanism; do not log it |
| `APP_URL` | No | Verified HTTPS API origin |
| `DB_CONNECTION` | No | `pgsql` only |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Host/user/db/password sensitive | Use attached staging Postgres private reference; keep password secret |
| `DB_URL` | Yes | Only if platform requires URL; staging DB only and avoid logging it |
| `FRONTEND_URL` | No | Exact Vercel staging origin, no wildcard |
| `SANCTUM_STATEFUL_DOMAINS` | No | Not needed for current admin Bearer token flow; evaluate separately if guest cart cookie requires stateful cross-site behavior |
| `SESSION_DOMAIN` | No | Configure only if cookie architecture requires it; current admin auth uses bearer token |
| `SESSION_SECURE_COOKIE` | No | `true` with HTTPS where cookies are used |
| `FILESYSTEM_DISK` | No | Only after persistent volume/object storage strategy selected |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | No | Explicitly choose supported drivers and provision required storage/tables |
| `DESKORA_ADMIN_EMAIL` | No | Unique staging admin email |
| `DESKORA_ADMIN_PASSWORD` | Yes | Unique strong staging-only secret; never use development default |
| `LOW_STOCK_THRESHOLD` | No | Optional, application-specific |

Do not expose `APP_KEY`, DB secrets, admin password, platform tokens, or tokens in frontend variables/bundles. Generate/cache Laravel config only after all variables are installed; do not include expanded secret output in logs.
