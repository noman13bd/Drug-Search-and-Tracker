#!/bin/sh

# Install Composer dependencies
composer install --no-dev --optimize-autoloader

# Generate application key if not set
php artisan key:generate --ansi

# Wait for MySQL to be ready
echo "Waiting for MySQL to be ready..."
sleep 15

# Run database migrations
php artisan migrate --force

# Start PHP-FPM
php-fpm
