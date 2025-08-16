FROM php:8.2-fpm-alpine

# Install system dependencies
RUN apk add --no-cache     git     curl     libzip-dev     zip     unzip     mysql-client     nodejs     npm

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql zip bcmath

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Expose port 95
EXPOSE 95

# Start PHP-FPM
CMD ["php-fpm"]