# syntax=docker/dockerfile:1

# 1. Binario oficial de Composer
FROM composer:2 AS composer_bin

# 2. Base PHP 8.4 + Apache con librerías del sistema y extensiones de Laravel
FROM php:8.4-apache AS base_php

RUN apt-get update && apt-get install -y --no-install-recommends \
    libfreetype6-dev \
    libicu-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl opcache pcntl pdo_mysql zip \
    && a2enmod rewrite

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/laravel.ini

WORKDIR /var/www/html

# 3. Dependencias PHP (sin paquetes de desarrollo)
FROM base_php AS dependencias_php

COPY --from=composer_bin /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# 4. Compilación de assets frontend con Vite y Tailwind
FROM node:22-alpine AS compilador_frontend

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci

COPY --from=dependencias_php /var/www/html/vendor ./vendor
COPY resources ./resources
RUN npm run build

# 5. Imagen final autocontenida
FROM base_php AS aplicacion

COPY . .
COPY --from=dependencias_php /var/www/html/vendor ./vendor
COPY --from=compilador_frontend /app/public/build ./public/build

RUN mkdir -p \
    storage/app/public \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache
