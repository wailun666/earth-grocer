FROM php:8.2-apache

# GD (QR codes / PDF images) + MySQL driver
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/*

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

# Frontend entry point is index.php at the web root (query-string routing),
# admin portal lives under /cms
EXPOSE 80
