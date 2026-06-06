FROM php:8.3-fpm

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y     git curl zip unzip libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev libpq-dev libjpeg62-turbo-dev libfreetype6-dev     && docker-php-ext-configure gd --with-freetype --with-jpeg     && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd intl zip     && pecl install redis     && docker-php-ext-enable redis     && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/scripts/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
