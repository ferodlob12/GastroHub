# docker/apache/Dockerfile
# Imagen oficial PHP 8.3 con servidor web Apache y extensiones para Laravel y MySQL

FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpng-dev \
    libxml2-dev \
    libonig-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache/entrypoint.sh /usr/local/bin/gastrohub-entrypoint.sh
RUN chmod +x /usr/local/bin/gastrohub-entrypoint.sh
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/gastrohub-entrypoint.sh"]
