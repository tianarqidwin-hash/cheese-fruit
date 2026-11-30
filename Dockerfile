
FROM php:8.4-apache

# Pasang driver MySQL dan kebutuhan Composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql mysqli zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Gunakan port 8080 agar sesuai dengan domain Railway
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' \
       /etc/apache2/sites-available/000-default.conf

# Salin Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

# Salin kode Cheese Fruit
COPY . .

# Instal dependensi PHP, termasuk Midtrans
RUN if [ -f composer.json ]; then \
      composer install --no-dev --no-interaction \
        --prefer-dist --optimize-autoloader; \
    fi

EXPOSE 8080

CMD ["apache2-foreground"]
