FROM php:8.2-fpm-alpine
RUN apk add --no-cache $PHPIZE_DEPS libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev icu-dev libxml2-dev oniguruma-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j2 pdo_mysql mysqli gd zip intl mbstring xml opcache \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del $PHPIZE_DEPS
COPY deploy/php/cbt-php.ini /usr/local/etc/php/conf.d/90-cbt.ini
COPY . /var/www/cbt
WORKDIR /var/www/cbt
RUN chown -R www-data:www-data /var/www/cbt
