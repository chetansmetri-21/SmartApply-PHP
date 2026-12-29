FROM php:8.3-apache

# Install SQLite & PostgreSQL dev headers, enable PDO drivers (SQLite + MySQL + PostgreSQL), and enable Apache modules
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libsqlite3-dev libpq-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql pdo_pgsql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Enable .htaccess overrides, Apache security hardening, and production PHP settings
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf "display_errors = Off\ndisplay_startup_errors = Off\nlog_errors = On\nerror_log = /proc/self/fd/2\nexpose_php = Off\nsession.use_strict_mode = 1\nsession.cookie_httponly = 1\nsession.cookie_samesite = Lax\n" > "$PHP_INI_DIR/conf.d/smartapply.ini" \
    && printf "ServerName localhost\nServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-enabled/smartapply-hardening.conf

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/database \
    && chown -R www-data:www-data /var/www/html/database

# Adapt Apache listen port dynamically and idempotently for cloud platforms (Render, Railway, Fly.io)
EXPOSE 8080
CMD ["/bin/sh", "-c", "PORT=${PORT:-8080}; sed -i -E \"s/^Listen [0-9]+/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i -E \"s/:[0-9]+>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
