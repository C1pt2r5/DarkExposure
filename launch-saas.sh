#!/bin/bash

# DarkExposure SaaS – Enterprise Launch Orchestrator
echo "Initializing DarkExposure SaaS Environment..."

# 1. Database & Tenancy Setup
docker-compose exec -T app php artisan migrate --force
docker-compose exec -T app php artisan db:seed --class=PlanSeeder

# 2. Storage Setup
docker-compose exec -T app php artisan storage:link

# 3. Cache & Performance Optimization
docker-compose exec -T app php artisan config:cache
docker-compose exec -T app php artisan route:cache
docker-compose exec -T app php artisan view:cache

# 4. Start Background Workers
docker-compose exec -T app php artisan horizon:terminate
docker-compose restart worker

# 5. Output Access Info
ONION_ADDR=$(cat tor_data/hostname 2>/dev/null || echo "darkexpXXXXXXXXXXXXXXXXXXXX.onion")

echo "--------------------------------------------------------"
echo "DarkExposure SaaS is LIVE"
echo "Portal URL: http://$ONION_ADDR"
echo "Admin Dashboard: http://$ONION_ADDR/admin"
echo "--------------------------------------------------------"
echo "Security: Magic Links Enabled | Zero-Logs Nginx Enabled"
