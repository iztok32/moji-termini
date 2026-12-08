# ─── Osnova: PHP-FPM z razširitvami in Composerjem ────────────────────────────
FROM php:8.5-fpm AS base

LABEL maintainer="Iztok Vozlič"

# Sistemske odvisnosti
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    supervisor \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    zip \
    unzip \
    curl \
    git \
    && rm -rf /var/lib/apt/lists/*

# PHP razširitve (pdo in OPcache sta v uradni sliki že vgrajena)
RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        gd \
        zip \
        bcmath \
        intl \
        pcntl \
        exif

# Composer — nameščen neposredno, brez dodatne slike
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/bin --filename=composer

WORKDIR /var/www/html

# PHP odvisnosti (predpomnjena plast)
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --optimize-autoloader \
    --prefer-dist

# ─── Gradnja sredstev (Vite) ──────────────────────────────────────────────────
# Wayfinder med gradnjo kliče `php artisan wayfinder:generate`, zato gradimo na PHP osnovi
# in dodamo Node.js iz uradne slike.
FROM base AS assets

COPY --from=node:24 /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24 /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# JS odvisnosti (predpomnjena plast)
COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
RUN composer dump-autoload --no-dev \
    && php artisan package:discover \
    && npm run build

# ─── Produkcijska slika ───────────────────────────────────────────────────────
FROM base AS production

# Izvorna koda in prevedena sredstva iz stopnje `assets`
COPY . .
COPY --from=assets /var/www/html/public/build ./public/build

# Dokončaj autoloader
RUN composer dump-autoload --optimize --no-dev

# Pravice: www-data piše samo v storage in bootstrap/cache (chown čez vso kodo bi
# podvojil vse datoteke v novo plast slike in je v Docker Desktopu zelo počasen)
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Docker nastavitve
COPY docker/nginx/default.conf /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
