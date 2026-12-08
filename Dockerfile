FROM php:8.2-apache

# Install system dependencies and required PHP extensions for JalSathi
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mysqli gd opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Use PHP production ini settings & configure safe upload/session defaults
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "upload_max_filesize = 8M"; \
        echo "post_max_size = 10M"; \
        echo "session.cookie_httponly = 1"; \
        echo "session.use_strict_mode = 1"; \
    } > "$PHP_INI_DIR/conf.d/jalsathi-prod.ini"

# Enable AllowOverride All so uploads/.htaccess blocks script execution, and suppress ServerName warning
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Copy application source (.dockerignore excludes env.local.php, .git, uploads)
COPY . /var/www/html/

# Create upload subdirectories and set least-privilege permissions for Apache www-data
RUN mkdir -p /var/www/html/uploads/complaints \
             /var/www/html/uploads/resolutions \
             /var/www/html/uploads/water_tests \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

EXPOSE 8080

# Bind Apache dynamically to Render's $PORT (defaults to 8080)
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
