# Use an official PHP runtime as a parent image
FROM php:7.4-apache

# Install required packages
RUN apt-get update && apt-get install -y libpng-dev zip unzip git curl \
    && docker-php-ext-install pdo_mysql mysqli bcmath gd

# Set environment variables
ENV APACHE_RUN_USER www-data
ENV APACHE_RUN_GROUP www-data

# Copy application source code to the container
COPY . /var/www/html/

# Enable mod_rewrite
RUN a2enmod rewrite