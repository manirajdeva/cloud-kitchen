FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libcurl4-openssl-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install pdo_mysql mbstring gd curl \
 && a2enmod rewrite expires deflate headers \
 && sed -i 's#/var/www/html#/var/www/html/public#g' /etc/apache2/sites-available/000-default.conf \
 && sed -i 's#AllowOverride None#AllowOverride All#g' /etc/apache2/apache2.conf \
 && rm -rf /var/lib/apt/lists/*
