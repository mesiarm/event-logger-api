# Produkčný build pre docker-compose.prod.yml. Pre lokálny vývoj pozri
# docker-compose.yml, ktorý používa docker/php/Dockerfile.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts


FROM node:24-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build


FROM php:8.3-fpm-bookworm AS prod
RUN docker-php-ext-enable opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /app
COPY --from=vendor --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY --chmod=755 docker/prod/entrypoint.sh /usr/local/bin/entrypoint
RUN mkdir -p storage/db && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]


FROM nginx:1.28-alpine AS web
# Šablóna: nginx do nej pri štarte doplní PHP_HOST.
COPY docker/prod/nginx.conf /etc/nginx/templates/default.conf.template
ENV PHP_HOST=php
COPY --from=vendor /app/public /app/public
COPY --from=assets /app/public/build /app/public/build
