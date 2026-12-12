FROM node:26-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY vite.config.mjs jsconfig.json ./
RUN npm run build

FROM php:8.5-apache-trixie AS runtime
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libpng-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql bcmath pcntl exif gd \
    && apt-mark manual libpq5 libpng16-16t64 \
    && apt-get purge -y --auto-remove libpq-dev libpng-dev \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite \
    && echo 'Listen 8000' > /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8000>/;s|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

FROM runtime AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY app ./app
COPY database ./database
RUN composer dump-autoload --no-dev --no-scripts --optimize && composer check-platform-reqs --no-dev

FROM runtime
COPY --from=dependencies /var/www/html/ ./
COPY artisan ./
COPY bootstrap ./bootstrap
COPY config ./config
COPY lang ./lang
COPY public ./public
COPY resources/views ./resources/views
COPY routes ./routes
COPY --from=assets /app/public/build ./public/build
RUN chown root:root /var/www/html \
    && chmod 755 /var/www/html \
    && echo 'expose_php = Off' > "$PHP_INI_DIR/conf.d/soketi-ui.ini" \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' >> /etc/apache2/apache2.conf \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
USER www-data
EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s \
    CMD curl -fsS http://127.0.0.1:8000/up || exit 1
