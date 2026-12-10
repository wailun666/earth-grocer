FROM php:8.2-apache

# GD (QR codes / PDF images) + MySQL driver
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/*

# Production PHP settings (display_errors off so warnings cannot corrupt
# headers) plus larger upload limits for CMS product images.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=20M\npost_max_size=24M\n' > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html

COPY . .

# ISRG Root X1 CA (committed to the repo) — TiDB Cloud Serverless uses
# Let's Encrypt certificates and requires TLS; this CA lets PDO verify the
# server certificate.
RUN cp deploy/isrgrootx1.pem /etc/ssl/certs/isrgrootx1.pem

# Composer dependencies: vendor/ is committed to the repo so the image
# build needs no network access (Render's build environment cannot always
# reach packagist.org). The install step only runs if vendor/ is missing.
RUN if [ ! -d vendor ]; then php composer.phar install --no-dev --optimize-autoloader; fi

# Apache runs as www-data; it needs write access for CMS image uploads and
# generated QR codes.
RUN chown -R www-data:www-data /var/www/html/public

# Frontend entry point is index.php at the web root (query-string routing),
# admin portal lives under /cms
EXPOSE 80
