# Use official PHP 8.4 with FPM as the base image to run Laravel
FROM php:8.4-fpm

# Update package list and install git & unzip (needed by Composer to download packages)
RUN apt-get update && apt-get install -y git unzip

# Install the MySQL/MariaDB PDO driver so PHP can connect to your database
RUN docker-php-ext-install pdo_mysql

# Copy the Composer binary from the official Composer image (no manual install needed)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set the working directory inside the container where all next commands run
WORKDIR /var/www/admin

# Copy only dependency files first so Docker caches Composer install if code changes
COPY composer.json composer.lock ./

# Install PHP packages without scripts/autoloader yet (app code isn't copied yet)
RUN composer install --no-scripts --no-autoloader

# Copy the rest of your Laravel application files into the container
COPY . .

# Generate the optimized Composer class autoloader now that all app files are present
RUN composer dump-autoload

# Give the web server user (www-data) ownership of writable folders (logs, cache, uploads)
RUN chown -R www-data:www-data storage bootstrap/cache
