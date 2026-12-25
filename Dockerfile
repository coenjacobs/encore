ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli-alpine AS base
RUN apk add --no-cache libzip \
    && apk add --no-cache --virtual .zip-build-deps libzip-dev $PHPIZE_DEPS \
    && docker-php-ext-install zip \
    && apk del .zip-build-deps

FROM base AS builder
COPY --from=composer:2.9.5 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /encore
COPY composer.json composer.lock ./
ENV COMPOSER_ROOT_VERSION=dev-main
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-interaction --no-progress
COPY . .

FROM builder AS develop
RUN apk add --no-cache --virtual .xdebug-build-deps linux-headers $PHPIZE_DEPS \
    && pecl install xdebug-3.5.1 \
    && docker-php-ext-enable xdebug \
    && apk del .xdebug-build-deps

FROM base AS packager
COPY --from=composer:2.9.5 /usr/bin/composer /usr/bin/composer
WORKDIR /encore
COPY composer.json composer.lock ./
COPY bin/ bin/
COPY src/ src/
ARG COMPOSER_ROOT_VERSION=dev-main
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress

FROM base AS application
COPY --from=packager /encore /encore
WORKDIR /project
ENTRYPOINT ["php", "/encore/bin/encore"]
