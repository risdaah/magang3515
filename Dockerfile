# Use an official PHP runtime as a parent image
FROM php:8.2-apache

# Install required packages
RUN apt-get update && apt-get install -y libpng-dev zip unzip git curl \
    && docker-php-ext-install pdo_mysql mysqli bcmath gd

# Set environment variables
ENV APACHE_RUN_USER www-data
ENV APACHE_RUN_GROUP www-data

# Copy application source code to the container
COPY . /var/www/html/

# Configure port 80, rewrite module, and uploads directory
RUN sed -i 's/Listen 80/Listen 0.0.0.0:80/g' /etc/apache2/ports.conf \
    && a2enmod rewrite \
    && mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80

# Clean conflicting MPM modules at container startup before running Apache
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* && a2enmod mpm_prefork && apache2-foreground"]