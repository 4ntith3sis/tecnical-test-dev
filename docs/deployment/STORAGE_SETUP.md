# Staging storage setup

## Current implementation

Laravel uses the `public` local disk (`storage/app/public`) by default and builds public URLs from `APP_URL` plus `/storage`. Local Compose has a persistent volume and startup creates the `public/storage` symlink. Railway ephemeral filesystem persistence and static serving are not established by this repository audit. Frontend image helper constructs API-origin `/storage/...` URLs; `next.config.ts` currently lists only localhost HTTP remote image pattern, though `ProductVisual` uses `unoptimized`.

## Staging decision required

Before image upload testing, select one:

1. Railway persistent volume mounted at Laravel public storage path, with explicitly verified public URL serving/symlink and backup behavior; or
2. S3-compatible object storage with staging-only bucket/credentials and tested Laravel disk configuration.

Do not rely on ephemeral container filesystem. Keep staging bucket/volume isolated from development/production. Verify upload validation, unique stored name, URL reachability, deletion semantics and survival across redeploy using dummy media. Never delete existing media as part of deployment.

No persistent Railway volume/object bucket has been provisioned; image persistence is BLOCKED.
