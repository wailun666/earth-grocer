FROM php:8.2-apache

# GD (QR codes / PDF images) + MySQL driver
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . .

# Install Composer dependencies (composer.phar is committed in the repo)
RUN php composer.phar install --no-dev --optimize-autoloader

# Frontend entry point is index.php at the web root (query-string routing),
# admin portal lives under /cms
EXPOSE 80
