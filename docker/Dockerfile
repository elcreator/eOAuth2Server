FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libicu-dev \
    && docker-php-ext-install zip gd intl pdo_mysql \
    && a2enmod rewrite \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && printf 'SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1\n' > /etc/apache2/conf-enabled/oauth.conf \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN git clone --depth 1 --branch 3.5.12 https://github.com/evolution-cms/evolution.git /tmp/evo \
    && cp -a /tmp/evo/. /var/www/html/ \
    && rm -rf /tmp/evo \
    && cd /var/www/html/core \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
