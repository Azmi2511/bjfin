#!/usr/bin/env bash
set -e

echo "Deploying BUMDes Kuala Alam..."

# Install PHP production dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# Run database migrations
php artisan migrate --force

# Create storage symlink if not already present
if [ ! -L "public/storage" ]; then
    php artisan storage:link
fi

# Clear and rebuild Laravel caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Deployment complete!"
