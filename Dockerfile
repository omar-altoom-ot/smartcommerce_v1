# syntax=docker/dockerfile:1
FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.4-apache-bookworm
ENV APP_ENV=production APP_DEBUG=false APP_NAME=SmartCommerce \
    DB_CONNECTION=pgsql LOG_CHANNEL=stderr SESSION_DRIVER=database \
    CACHE_STORE=database QUEUE_CONNECTION=sync PORT=10000

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libpq-dev libonig-dev libzip-dev libicu-dev \
    libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j2 pdo_pgsql pdo_mysql mbstring zip intl bcmath gd opcache \
    && a2enmod rewrite headers setenvif \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=frontend /app/public/build /var/www/html/public/build

RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs storage/app/public bootstrap/cache public/uploads/products \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads

COPY <<'APACHE' /etc/apache2/sites-available/000-default.conf
<VirtualHost *:10000>
    DocumentRoot /var/www/html/public
    ServerName localhost
    SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on
    <Directory /var/www/html/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <Directory /var/www/html/public/uploads>
        AllowOverride None
        Options -Indexes -ExecCGI
        <FilesMatch "\.(php[0-9]?|phtml|phar)$">
            Require all denied
        </FilesMatch>
    </Directory>
    ErrorLog /dev/stderr
    CustomLog /dev/stdout combined
</VirtualHost>
APACHE

COPY <<'START' /usr/local/bin/smartcommerce-start
#!/bin/sh
set -eu
: "${APP_KEY:?Set APP_KEY in Render Environment}"
if [ -z "${APP_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL:-http://localhost:10000}"
fi
if [ "${DB_CONNECTION:-}" = "pgsql" ]; then
    : "${DB_URL:?Set DB_URL to the Render PostgreSQL internal URL}"
fi
su -s /bin/sh www-data -c 'php artisan config:clear --no-interaction'
su -s /bin/sh www-data -c 'php artisan migrate --force --no-interaction'
if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction
fi
exec apache2-foreground
START
RUN chmod 755 /usr/local/bin/smartcommerce-start
EXPOSE 10000
CMD ["/usr/local/bin/smartcommerce-start"]
