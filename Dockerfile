FROM php:8.3-apache

# Install SQLite dev headers & enable PDO drivers (SQLite + MySQL) and Apache mod_rewrite
RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Enable .htaccess overrides for clean URLs and security rules
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/database

# Adapt Apache listen port dynamically for cloud platforms (Render, Railway, Fly.io)
EXPOSE 8080
CMD ["/bin/sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
