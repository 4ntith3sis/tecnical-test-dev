# Railway repository-root build context; source and lockfile are under backend/.
# No dependency resolution occurs at runtime.
FROM --platform=$BUILDPLATFORM composer:2.8.10 AS dependencies
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
COPY backend/artisan ./artisan
COPY backend/bootstrap/ bootstrap/
COPY backend/config/ config/
COPY backend/database/ database/
COPY backend/routes/ routes/
COPY backend/foundation/app/ app/
COPY backend/foundation/bootstrap/ bootstrap/
COPY backend/foundation/config/ config/
COPY backend/foundation/database/ database/
COPY backend/foundation/routes/ routes/
COPY backend/config/filesystems.php config/filesystems.php
COPY backend/config/logging.php config/logging.php
COPY backend/config/cache.php config/cache.php
COPY backend/config/session.php config/session.php
COPY backend/bootstrap/providers.php bootstrap/providers.php
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --optimize-autoloader

FROM --platform=$TARGETPLATFORM php:8.2.28-cli-bookworm AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libzip-dev libicu-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_pgsql bcmath intl zip pcntl
WORKDIR /var/www/html
COPY backend/ .
# The foundation tree is authoritative for application code and Laravel config.
COPY backend/foundation/app/ app/
COPY backend/foundation/bootstrap/ bootstrap/
COPY backend/foundation/config/ config/
COPY backend/foundation/database/ database/
COPY backend/foundation/routes/ routes/
COPY backend/config/filesystems.php config/filesystems.php
COPY backend/config/logging.php config/logging.php
COPY backend/config/cache.php config/cache.php
COPY backend/config/session.php config/session.php
COPY backend/bootstrap/providers.php bootstrap/providers.php
COPY --from=dependencies /app/vendor/ vendor/
RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 8000
CMD ["sh", "-c", "exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}"]
