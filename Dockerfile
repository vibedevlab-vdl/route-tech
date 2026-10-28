FROM php:8.2-apache

# Install system libraries and PHP extensions
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo pdo_sqlite pdo_mysql gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Set Apache DocumentRoot and permissions
ENV APACHE_DOCUMENT_ROOT=/var/www/html
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Configure writable data directory outside web root
RUN mkdir -p /var/route-tech/sessions /var/route-tech/uploads \
    && chown -R www-data:www-data /var/route-tech \
    && chmod -R 770 /var/route-tech

# Copy source code
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Default to SQLite for zero-configuration cloud hosting; MySQL can be enabled via env
ENV ROUTETECH_DB_DRIVER=sqlite
ENV ROUTETECH_DATA_DIR=/var/route-tech

EXPOSE 80

CMD ["apache2-foreground"]
