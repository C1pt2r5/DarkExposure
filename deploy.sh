#!/bin/bash

# DarkExposure Auto-Deploy Script
echo "Starting Deployment of DarkExposure..."

# Update Repository
git pull origin main

# PHP Dependencies
docker-compose exec -T app composer install --optimize-autoloader --no-dev

# Database Migrations
docker-compose exec -T app php artisan migrate --force

# Optimization
docker-compose exec -T app php artisan config:cache
docker-compose exec -T app php artisan route:cache
docker-compose exec -T app php artisan view:cache
docker-compose exec -T app php artisan filament:cache-components

# Restart Queues for fresh code
docker-compose exec -T app php artisan horizon:terminate

# Tor Freshness (Optional: Rotate immediately on deploy)
docker-compose exec -T app php artisan tor:renew

echo "Deployment Successful - System is Hardened and Anonymous."
