FROM public.ecr.aws/docker/library/php:8.4-fpm-alpine

RUN apk add --no-cache \
    bash \
    curl \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    openssl-dev \
    zip \
    unzip \
    && docker-php-ext-install -j$(nproc) \
    bcmath \
    intl \
    mbstring \
    opcache \
    pcntl \
    pdo_mysql \
    zip \
    && rm -rf /var/cache/apk/*

COPY --from=public.ecr.aws/docker/library/composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/backend

RUN chown -R www-data:www-data /var/www/backend
