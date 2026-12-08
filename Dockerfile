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

# Fix MPM conflict, enable mod_rewrite, and set folder permissions
RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork rewrite \
    && mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads