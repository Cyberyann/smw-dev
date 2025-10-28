FROM php:8.3-rc-fpm-alpine

# System dependancies Installation
RUN apk add --no-cache \
    postgresql-dev \
    curl-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libxml2-dev \
    oniguruma-dev \
    zip \
    unzip \
    linux-headers \
    libzip-dev

# Configuration and installation of PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg

# Installation of base extensions
RUN docker-php-ext-install -j$(nproc) \
    pdo \
    pdo_pgsql \
    pgsql \
    gd \
    mbstring \
    opcache \
    simplexml \
    intl \
    zip \
    calendar

# Installation of Xdebug
RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug

# PHP configuration
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=4000'; \
    echo 'opcache.revalidate_freq=2'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Xdebug configuration
RUN { \
    echo 'xdebug.mode=debug,coverage'; \
    echo 'xdebug.start_with_request=yes'; \
    echo 'xdebug.client_host=host.docker.internal'; \
    echo 'xdebug.client_port=9003'; \
    echo 'xdebug.log=/var/log/php/xdebug.log'; \
    } > /usr/local/etc/php/conf.d/xdebug.ini

# Composer installation
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Work folder configuration
WORKDIR /var/www/html

# Logs folder creation
RUN mkdir -p /var/log/php && chown www-data:www-data /var/log/php

# PHP-FPM logs configuration
RUN echo "php_admin_value[error_log] = /var/log/php/php-fpm-error.log" >> /usr/local/etc/php-fpm.d/www.conf \
    && echo "php_admin_flag[log_errors] = on" >> /usr/local/etc/php-fpm.d/www.conf

# Add job crontab
RUN mkdir /etc/periodic/everymin
COPY mediawiki_jobs /etc/periodic/everymin
RUN chmod +x /etc/periodic/everymin/mediawiki_jobs
RUN echo "*       *       *       *       *       run-parts /etc/periodic/everymin" >> /var/spool/cron/crontabs/root

EXPOSE 9000

CMD ["php-fpm"]