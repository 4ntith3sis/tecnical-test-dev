FROM composer:2.8.10 AS composer-bin
FROM php:8.2.28-cli-bookworm AS development
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev \
    && docker-php-ext-install pdo_pgsql pgsql bcmath intl zip pcntl \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json /opt/deskora-foundation/composer.json
COPY foundation/app/ /opt/deskora-foundation/app/
COPY foundation/bootstrap/ /opt/deskora-foundation/bootstrap/
COPY foundation/config/ /opt/deskora-foundation/config/
COPY foundation/database/ /opt/deskora-foundation/database/
COPY foundation/routes/ /opt/deskora-foundation/routes/
COPY foundation/tests/ /opt/deskora-foundation/tests/
COPY foundation/phpunit.xml /opt/deskora-foundation/phpunit.xml
COPY docker-entrypoint.sh /usr/local/bin/deskora-entrypoint
RUN chmod +x /usr/local/bin/deskora-entrypoint
EXPOSE 8000
ENTRYPOINT ["deskora-entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
