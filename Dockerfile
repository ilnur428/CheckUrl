FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev libonig-dev libcurl4-openssl-dev libsqlite3-dev default-mysql-client \
    && docker-php-ext-install pdo_mysql pdo_sqlite intl curl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/checkurl-entrypoint

RUN chmod +x /usr/local/bin/checkurl-entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["checkurl-entrypoint"]
CMD ["apache2-foreground"]