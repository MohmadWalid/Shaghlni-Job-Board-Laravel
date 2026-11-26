# One Dockerfile for both apps.
# Build from the repo root:  --build-arg APP_DIR=job-app  (or job-backoffice)
#
# Base image: PHP 8.4 + PHP-FPM + Nginx in one container (works on Arm/Oracle A1).
# It listens on port 8080 and serves /var/www/html/public.
FROM serversideup/php:8.4-fpm-nginx

ARG APP_DIR
# 1 = skip dev packages. The back office needs 0, because its seeder uses Faker (a dev package).
ARG COMPOSER_NO_DEV=1

USER root
RUN install-php-extensions bcmath intl
USER www-data

WORKDIR /var/www/html
COPY --chown=www-data:www-data ${APP_DIR}/ /var/www/html/

RUN if [ "$COMPOSER_NO_DEV" = "1" ]; then DEV_FLAG="--no-dev"; else DEV_FLAG=""; fi \
    && composer install $DEV_FLAG --no-interaction --no-scripts --prefer-dist --optimize-autoloader \
    && php artisan package:discover --ansi
