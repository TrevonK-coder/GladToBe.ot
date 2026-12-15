# Glad To Be shop: one container for Vercel (or any Docker host).
# Stage 1 builds the Vite/Tailwind assets, stage 2 installs PHP deps,
# stage 3 runs Laravel on FrankenPHP and listens on $PORT.

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader --ignore-platform-reqs

FROM dunglas/frankenphp:1-php8.3
RUN install-php-extensions pdo_pgsql pdo_mysql gd intl zip bcmath opcache
WORKDIR /app
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
RUN rm -f gtb.zip gtb01.zip .env \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
ENV APP_ENV=production \
    LOG_CHANNEL=stderr \
    PORT=8080
EXPOSE 8080
# Caches are built at start so they pick up the env vars set in Vercel.
# Migrations run on start; GtbMerchSeeder only fills an empty shop.
CMD php artisan config:cache && php artisan route:cache && php artisan view:cache \
    && php artisan migrate --force \
    && php artisan db:seed --class=GtbMerchSeeder --force \
    && exec frankenphp php-server --root public --listen ":${PORT}"
