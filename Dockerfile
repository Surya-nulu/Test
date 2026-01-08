# Use the official PHP image with Apache (just like XAMPP)
FROM php:8.2-apache

# Install the mysqli extension (needed to connect to databases)
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable Apache mod_rewrite (useful for .htaccess files later)
RUN a2enmod rewrite