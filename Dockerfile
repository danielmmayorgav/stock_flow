# syntax=docker/dockerfile:1
#
# ÚNICA fuente de la versión de PHP del proyecto. Se puede sobrescribir con la
# variable PHP_VERSION (docker-compose la pasa como build arg). Composer, artisan,
# las pruebas y la aplicación corren siempre con esta versión, nunca con la local.
ARG PHP_VERSION=8.4

# ---------- 1. Compilar el frontend (React + Vite) ----------
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# ---------- 2. Base común: PHP + extensiones + Apache + Composer ----------
FROM php:${PHP_VERSION}-apache AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip opcache \
    && apt-get purge -y --auto-remove \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN a2enmod rewrite headers
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-stockflow.ini

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html
EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]

# ---------- 3. Desarrollo: el código se monta desde el host (compose.dev.yml) ----------
FROM base AS dev
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/zz-stockflow-dev.ini
ENV CONTAINER_ROLE=dev \
    COMPOSER_HOME=/tmp/composer

# ---------- 4. Producción (objetivo por defecto) ----------
FROM base AS app
COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/zz-stockflow-prod.ini

# Dependencias de PHP en una capa propia (se reutiliza si composer.lock no cambia)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && mkdir -p storage/app/public/products storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fs http://localhost/api/public/settings > /dev/null || exit 1
