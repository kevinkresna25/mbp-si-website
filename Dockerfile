# base: PHP 8.4 + ekstensi yang dipakai Laravel/Filament; juga dipakai scripts/vm-test.sh untuk tes.
FROM php:8.4-apache AS base
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/download/2.9.10/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl zip bcmath gd exif opcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf
COPY docker/php.ini $PHP_INI_DIR/conf.d/99-mbp.ini
WORKDIR /var/www/html

# assets: Vite build (Node hanya di tahap build, tidak di server).
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# app: image deploy uji.
FROM base AS app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
COPY --from=assets /app/public/build public/build
RUN composer dump-autoload --optimize --no-dev \
 && php artisan filament:assets \
 && chown -R www-data:www-data storage bootstrap/cache
