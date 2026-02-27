#!/bin/bash

# DarkExposure Node Deployment Utility (v1.0.0-GOLD)
# (C) 2026 DarkExposure Intelligence Platform
# ------------------------------------------------------------
# WARNING: Licensed for Private Use Only. 
# Unauthorized Redistribution triggers license termination.
# ------------------------------------------------------------

echo "🌑 DarkExposure Node Installation Initiated..."

# Check Dependencies
command -v docker >/dev/null 2>&1 || { echo "Error: Docker is required."; exit 1; }
command -v docker-compose >/dev/null 2>&1 || { echo "Error: Docker Compose is required."; exit 1; }

# 1. Environment Deployment
if [ ! -f .env ]; then
    echo "Creating production environment..."
    cp .env.example .env
    # Add unique Node ID
    echo "NODE_ID=$(openssl rand -hex 8)" >> .env
    echo "APP_KEY=$(openssl rand -base64 32)" >> .env
fi

# 2. Build & Launch Containers
echo "Building enterprise ecosystem..."
docker-compose up -d --build

# 3. Secure Setup
echo "Hardening database shards..."
docker-compose exec -T app php artisan migrate --force
docker-compose exec -T app php artisan db:seed --class=PlanSeeder

# 4. Finalizing Stealth Config
echo "Generating .onion identity..."
while [ ! -f tor_data/hostname ]; do
    echo "Waiting for Tor Hidden Service to generate address..."
    sleep 5
done

ONION_ADDR=$(cat tor_data/hostname)

echo "--------------------------------------------------------"
echo "✅ DARKEXPOSURE NODE IS LIVE"
echo "HOSTNAME: $ONION_ADDR"
echo "--------------------------------------------------------"
echo "INSTRUCTIONS:"
echo "1. Access Admin at http://$ONION_ADDR/admin"
echo "2. Run 'docker-compose exec app php artisan make:filament-user' to create your seed admin."
echo "3. Connect Telegram Bot via BOT_TOKEN in .env"
echo "--------------------------------------------------------"
echo "Welcome to the shadows. Collect safely."
