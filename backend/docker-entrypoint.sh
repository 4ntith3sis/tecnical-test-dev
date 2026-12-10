#!/bin/sh
set -eu

if [ ! -f artisan ]; then
  composer create-project laravel/laravel:^12.0 /tmp/deskora-laravel --no-interaction --prefer-dist
  cp -a /tmp/deskora-laravel/. /var/www/html/
  mkdir -p /var/www/html/bootstrap/cache /var/www/html/storage/framework/{cache/data,sessions,views} /var/www/html/storage/logs
fi
cp /opt/deskora-foundation/composer.json /var/www/html/composer.json
if [ -f /var/www/html/.env ]; then
  sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=pgsql/; s/^DB_HOST=.*/DB_HOST=postgres/; s/^DB_PORT=.*/DB_PORT=5432/; s/^DB_DATABASE=.*/DB_DATABASE=deskora/; s/^DB_USERNAME=.*/DB_USERNAME=deskora/; s/^DB_PASSWORD=.*/DB_PASSWORD=deskora_dev_password/; s/^CACHE_STORE=.*/CACHE_STORE=file/' /var/www/html/.env
  if ! grep -q '^DB_PASSWORD=' /var/www/html/.env; then echo 'DB_PASSWORD=deskora_dev_password' >> /var/www/html/.env; fi
  if ! grep -q '^CACHE_STORE=' /var/www/html/.env; then echo 'CACHE_STORE=file' >> /var/www/html/.env; fi
fi
if [ ! -f /var/www/html/.deskora-composer-ready ]; then
  rm -f /var/www/html/composer.lock
  composer update --no-interaction --prefer-dist
  touch /var/www/html/.deskora-composer-ready
fi
cp -Rf /opt/deskora-foundation/app/. /var/www/html/app/
cp -Rf /opt/deskora-foundation/database/migrations/. /var/www/html/database/migrations/
cp -Rf /opt/deskora-foundation/database/seeders/. /var/www/html/database/seeders/
cp -Rf /opt/deskora-foundation/database/factories/. /var/www/html/database/factories/
cp -Rf /opt/deskora-foundation/routes/. /var/www/html/routes/
cp -Rf /opt/deskora-foundation/bootstrap/. /var/www/html/bootstrap/
cp -Rf /opt/deskora-foundation/config/. /var/www/html/config/
if [ ! -L /var/www/html/public/storage ]; then
  php artisan storage:link
fi
cp -Rf /opt/deskora-foundation/tests/Feature/. /var/www/html/tests/Feature/
if [ -f /opt/deskora-foundation/tests/bootstrap.php ]; then cp /opt/deskora-foundation/tests/bootstrap.php /var/www/html/tests/bootstrap.php; fi
composer dump-autoload --no-interaction --no-scripts
cp /opt/deskora-foundation/phpunit.xml /var/www/html/phpunit.xml
cp /opt/deskora-foundation/composer.json /var/www/html/composer.json
composer dump-autoload --no-interaction --no-scripts
php artisan package:discover --ansi
if [ "${APP_ENV:-local}" = "local" ] && [ "${DESKORA_AUTO_SEED_DEMO_CATALOG:-true}" = "true" ]; then
  php artisan migrate --force
  php artisan deskora:ensure-demo-catalog
  php artisan deskora:ensure-development-admin
fi
exec "$@"
