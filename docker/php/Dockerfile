FROM php:8.3-fpm-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

RUN apk add --no-cache \
        zlib \
        libzip \
        libpng \
        libjpeg-turbo \
        postgresql-libs \
    && apk add --no-cache --virtual .build-deps \
        zlib-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        postgresql-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        opcache \
        zip \
        gd \
        bcmath \
        pgsql \
        pdo_pgsql \
    && apk del .build-deps

RUN { \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'memory_limit = 128M'; \
      echo 'upload_max_filesize = 5M'; \
      echo 'post_max_size = 8M'; \
      echo 'max_file_uploads = 20'; \
      echo 'session.gc_maxlifetime = 604800'; \
    } > /usr/local/etc/php/conf.d/hextavern.ini

COPY . .
