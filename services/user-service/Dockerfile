FROM serversideup/php:8.5-fpm-nginx-alpine AS base

USER root

RUN install-php-extensions gd

USER www-data

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader

# ---- dev stage ----
FROM base AS dev

ARG USER_ID
ARG GROUP_ID

USER root
RUN docker-php-serversideup-set-id www-data $USER_ID:$GROUP_ID && \
    docker-php-serversideup-set-file-permissions --owner $USER_ID:$GROUP_ID --service nginx
USER www-data

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --optimize

# ---- prod stage ----
FROM base AS prod

COPY --chown=www-data:www-data . .
USER www-data
RUN composer dump-autoload --optimize