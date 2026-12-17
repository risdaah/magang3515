# Use an official PHP runtime as a parent image
FROM php:8.2-apache

# Install required packages
RUN apt-get update && apt-get install -y libpng-dev zip unzip git curl \
    && docker-php-ext-install pdo_mysql mysqli bcmath gd \
    && rm -rf /var/lib/apt/lists/*

# Increase PHP upload limits
RUN printf "upload_max_filesize=20M\npost_max_size=25M\nmemory_limit=128M\n" > /usr/local/etc/php/conf.d/uploads.ini

# Set environment variables
ENV APACHE_RUN_USER www-data
ENV APACHE_RUN_GROUP www-data

# Copy application source code to the container
COPY . /var/www/html/

# Configure port 80 and rewrite module
RUN sed -i 's/Listen 80/Listen 0.0.0.0:80/g' /etc/apache2/ports.conf \
    && a2enmod rewrite

EXPOSE 80

# Ensure upload directories exist with www-data permissions at startup (overrides root-mounted volumes)
CMD ["sh", "-c", "mkdir -p /var/www/html/uploads/panduan /var/www/html/uploads/profil /var/www/html/uploads/dokumen /var/www/html/uploads/laporan /var/www/html/uploads/perizinan /var/www/html/uploads/bukti_manual /var/www/html/api/uploads/bukti_manual && chown -R www-data:www-data /var/www/html/uploads /var/www/html/api/uploads && chmod -R 775 /var/www/html/uploads /var/www/html/api/uploads && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* && a2enmod mpm_prefork && apache2-foreground"]