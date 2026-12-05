FROM php:8.2-apache

# Install PDO MySQL extension (fileinfo, mbstring, openssl are included in official PHP image)
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

WORKDIR /var/www/html

# Copy application files (config/env.local.php and .git are excluded via .dockerignore)
COPY . /var/www/html/

# Ensure upload directories exist and are writable by Apache
RUN mkdir -p /var/www/html/uploads/complaints \
             /var/www/html/uploads/resolutions \
             /var/www/html/uploads/water_tests \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

# Support Render's dynamic $PORT environment variable (defaults to 80)
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
