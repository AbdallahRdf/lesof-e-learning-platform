FROM serversideup/php:8.5-fpm-nginx-alpine@sha256:d27a51b081a9031fb6a4fd594691e7651b25f4cf7e687f664c614d63ab581e2b AS base

USER root  

RUN install-php-extensions sockets amqp bcmath

USER www-data 

WORKDIR /var/www/html  

COPY composer.json composer.lock ./

RUN composer install --no-scripts --no-autoloader 

# ---- Dev Stage ----
FROM base AS dev

ARG USER_ID
ARG GROUP_ID

USER root

RUN docker-php-serversideup-set-id www-data $USER_ID:$GROUP_ID && \
	docker-php-serversideup-set-file-permissions --owner $USER_ID:$GROUP_ID --service nginx

USER www-data

COPY --chown=www-data:www-data . .

RUN composer dump-autoload --optimize

# ---- Prod Stage ----
FROM base AS prod

COPY --chown=www-data:www-data . .

USER www-data

RUN composer dump-autoload --optimize
