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
# dump-autoload generates vendor/autoload_runtime.php, which --no-scripts does not create
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --no-scripts \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload \
    && mkdir -p var /data/documents \
    && chown www-data:www-data var /data/documents

# FPM and bin/console run as the same user, so both can write to var/
USER www-data
