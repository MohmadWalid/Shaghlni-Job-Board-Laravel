FROM php:8.4-fpm

RUN apt-get update && apt-get install -y git unzip
RUN docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/admin

# Copied first so Docker caches the Composer install
COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload

# PHP-FPM runs as www-data and must write here
RUN chown -R www-data:www-data storage bootstrap/cache
