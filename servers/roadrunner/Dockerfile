ARG PHP_IMAGE

FROM ghcr.io/roadrunner-server/roadrunner:3.3.2 AS roadrunner

FROM composer:2.11.3 AS vendor
WORKDIR /worker
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --ignore-platform-reqs

FROM ${PHP_IMAGE}
RUN docker-php-ext-install sockets
COPY --from=roadrunner /usr/bin/rr /usr/local/bin/rr
COPY --from=vendor /worker/vendor /worker/vendor
CMD ["rr", "serve", "-c", "/app/servers/roadrunner/rr.yaml"]
