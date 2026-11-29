FROM php:8.3-fpm-alpine

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS oniguruma-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && apk add --no-cache oniguruma \
    && apk del .build-deps

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
RUN mkdir -p storage/logs storage/rate-limits storage/backups \
    && chown -R www-data:www-data storage \
    && chmod 700 storage/logs storage/rate-limits storage/backups

USER www-data
EXPOSE 9000
CMD ["php-fpm"]
