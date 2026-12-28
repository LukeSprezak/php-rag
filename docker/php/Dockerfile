FROM php:8.5-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends poppler-utils \
    && rm -rf /var/lib/apt/lists/*

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions @composer pdo_pgsql redis pcntl intl zip

COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./
# dump-autoload generuje vendor/autoload_runtime.php, którego --no-scripts nie tworzy
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --no-scripts \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload \
    && mkdir -p var /data/documents \
    && chown www-data:www-data var /data/documents

# FPM i bin/console działają jako ten sam użytkownik, więc oba mogą pisać do var/
USER www-data
