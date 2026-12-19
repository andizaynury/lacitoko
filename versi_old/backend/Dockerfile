FROM php:8.3-fpm-alpine

RUN apk add --no-cache $PHPIZE_DEPS git unzip icu-dev oniguruma-dev libzip-dev \
 && docker-php-ext-install pdo_mysql mbstring intl zip opcache \
 && apk del $PHPIZE_DEPS

RUN adduser -D -u 1000 app
WORKDIR /var/www/html

COPY composer.json composer.lock* ./
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
 && composer install --no-dev --no-interaction --prefer-dist || true

COPY . .
RUN mkdir -p /var/www/uploads && chown -R app:app /var/www/uploads /var/www/html

USER app
EXPOSE 9000
CMD ["php-fpm", "-F"]