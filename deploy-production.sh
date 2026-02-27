    #!/bin/bash
# =============================================================================
# DarkExposure - Production Deployment Script
# Usage: ./deploy-production.sh [domain] [email]
# =============================================================================

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Print colored message
print_msg() {
    echo -e "${2}${1}${NC}"
}

# Check if running as root
if [ "$EUID" -ne 0 ]; then
    print_msg "Please run as root or with sudo" "$RED"
    exit 1
fi

# Get arguments
DOMAIN=${1:-}
EMAIL=${2:-"admin@${DOMAIN}"}

print_msg "================================================" "$BLUE"
print_msg "  DarkExposure Production Deployment" "$BLUE"
print_msg "================================================" "$BLUE"
echo ""

# Check for required arguments
if [ -z "$DOMAIN" ]; then
    print_msg "Usage: $0 your-domain.com [email]" "$YELLOW"
    print_msg "Example: $0 darkexposure.com admin@darkexposure.com" "$YELLOW"
    exit 1
fi

# Step 1: System Update
print_msg "Step 1: Updating system..." "$YELLOW"
apt update && apt upgrade -y
apt install -y curl git ufw fail2ban certbot

# Step 2: Install Docker if not installed
print_msg "Step 2: Checking Docker installation..." "$YELLOW"
if ! command -v docker &> /dev/null; then
    print_msg "Installing Docker..." "$YELLOW"
    curl -fsSL https://get.docker.com | sh
    systemctl enable docker
    systemctl start docker
    print_msg "✓ Docker installed" "$GREEN"
else
    print_msg "✓ Docker already installed" "$GREEN"
fi

# Step 3: Configure Firewall
print_msg "Step 3: Configuring firewall..." "$YELLOW"
ufw --force reset
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 8080/tcp
ufw --force enable
print_msg "✓ Firewall configured" "$GREEN"

# Step 4: Clone/Copy Application
print_msg "Step 4: Setting up application..." "$YELLOW"
APP_DIR="/opt/darkexposure"

if [ -d "$APP_DIR" ]; then
    print_msg "Application directory exists, updating..." "$YELLOW"
    cd "$APP_DIR"
    git pull 2>/dev/null || true
else
    print_msg "Cloning application..." "$YELLOW"
    git clone https://github.com/your-username/darkexposure.git "$APP_DIR"
    cd "$APP_DIR"
fi

# Step 5: Create environment file
print_msg "Step 5: Creating environment configuration..." "$YELLOW"

# Generate secure passwords
DB_PASSWORD=$(openssl rand -base64 32)
REDIS_PASSWORD=$(openssl rand -base64 32)
MEILI_KEY=$(openssl rand -base64 32)
APP_KEY="base64:$(openssl rand -base64 32)"

cat > "$APP_DIR/.env" << ENVEOF
# =============================================================================
# DarkExposure Production Configuration
# Generated: $(date)
# =============================================================================

APP_NAME=DarkExposure
APP_ENV=production
APP_KEY=${APP_KEY}
APP_DEBUG=false
APP_URL=https://${DOMAIN}
ONION_URL=http://localhost:8080

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=darkexposure
DB_USERNAME=sentinel
DB_PASSWORD=${DB_PASSWORD}

REDIS_HOST=redis
REDIS_PASSWORD=${REDIS_PASSWORD}
REDIS_PORT=6379
REDIS_CACHE_HOST=redis-cache

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
BROADCAST_DRIVER=log

SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://meilisearch:7700
MEILISEARCH_KEY=${MEILI_KEY}

TOR_PROXY=socks5h://tor:9050
TOR_CONTROL_HOST=tor
TOR_CONTROL_PORT=9051
TOR_CONTROL_PASSWORD=$(openssl rand -base64 24)
TOR_ENABLED=true

FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=localhost
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=noreply@${DOMAIN}
MAIL_FROM_NAME="\${APP_NAME}"

# Add your API keys here
GROK_API_KEY=
ANTHROPIC_API_KEY=
OPENAI_API_KEY=
AI_PROVIDER=grok

TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=

STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=

SENTRY_LARAVEL_DSN=
ENVEOF

print_msg "✓ Environment configuration created" "$GREEN"

# Step 6: SSL Certificates
print_msg "Step 6: Setting up SSL certificates..." "$YELLOW"
mkdir -p "$APP_DIR/storage/ssl"

# Stop nginx if running to allow certbot
docker compose -f "$APP_DIR/docker-compose.production.yml" down nginx 2>/dev/null || true

# Get SSL certificate
if certbot certonly --standalone -d "$DOMAIN" --non-interactive --agree-tos --email "$EMAIL"; then
    cp "/etc/letsencrypt/live/$DOMAIN/fullchain.pem" "$APP_DIR/storage/ssl/"
    cp "/etc/letsencrypt/live/$DOMAIN/privkey.pem" "$APP_DIR/storage/ssl/"
    chmod 600 "$APP_DIR/storage/ssl"/*.pem
    print_msg "✓ SSL certificates obtained" "$GREEN"
else
    print_msg "⚠ SSL certificate setup failed. Using self-signed certificate..." "$YELLOW"
    openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
        -keyout "$APP_DIR/storage/ssl/privkey.pem" \
        -out "$APP_DIR/storage/ssl/fullchain.pem" \
        -subj "/CN=$DOMAIN"
fi

# Step 7: Build and Deploy
print_msg "Step 7: Building and deploying containers..." "$YELLOW"
cd "$APP_DIR"

# Build containers
docker compose -f docker-compose.production.yml build

# Start containers
docker compose -f docker-compose.production.yml up -d

# Wait for services
print_msg "Waiting for services to start..." "$YELLOW"
sleep 30

# Step 8: Database Setup
print_msg "Step 8: Setting up database..." "$YELLOW"
docker compose -f docker-compose.production.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.production.yml exec -T app php artisan key:generate --force 2>/dev/null || true

# Step 9: Optimize
print_msg "Step 9: Optimizing for production..." "$YELLOW"
docker compose -f docker-compose.production.yml exec -T app php artisan config:cache 2>/dev/null || true
docker compose -f docker-compose.production.yml exec -T app php artisan route:cache 2>/dev/null || true
docker compose -f docker-compose.production.yml exec -T app php artisan view:cache 2>/dev/null || true
docker compose -f docker-compose.production.yml exec -T app php artisan storage:link 2>/dev/null || true

# Step 10: Setup Backup Cron
print_msg "Step 10: Setting up automated backups..." "$YELLOW"
(crontab -l 2>/dev/null; echo "0 2 * * * $APP_DIR/infrastructure/backup/backup-database.sh >> /var/log/darkexposure-backup.log 2>&1") | crontab -

# Create log file
touch /var/log/darkexposure-backup.log
chmod 644 /var/log/darkexposure-backup.log

print_msg "✓ Automated backups configured" "$GREEN"

# Get Tor onion address
print_msg "Getting Tor hidden service address..." "$YELLOW"
sleep 5
ONION_ADDRESS=$(docker compose -f docker-compose.production.yml exec -T tor cat /var/lib/tor/hidden_service/hostname 2>/dev/null || echo "Not available yet")

# Final Status
echo ""
print_msg "================================================" "$GREEN"
print_msg "  Deployment Complete!" "$GREEN"
print_msg "================================================" "$GREEN"
echo ""
print_msg "Services running:" "$WHITE"
docker compose -f docker-compose.production.yml ps
echo ""
print_msg "Access your application:" "$WHITE"
print_msg "  - Main Site: https://${DOMAIN}" "$CYAN"
print_msg "  - Admin Panel: https://${DOMAIN}/admin" "$CYAN"
print_msg "  - API: https://${DOMAIN}/api" "$CYAN"
print_msg "  - Tor Hidden Service: http://${ONION_ADDRESS}" "$CYAN"
echo ""
print_msg "Important Information:" "$YELLOW"
echo "  - Database Password: ${DB_PASSWORD}"
echo "  - Redis Password: ${REDIS_PASSWORD}"
echo "  - Meilisearch Key: ${MEILI_KEY}"
echo ""
print_msg "Save these credentials securely!" "$RED"
echo ""
print_msg "To create an admin user, run:" "$WHITE"
echo "  docker compose -f $APP_DIR/docker-compose.production.yml exec app php artisan tinker"
echo ""
print_msg "Then execute:" "$WHITE"
echo '  \App\Models\User::create(["name"=>"Admin","email"=>"admin@'${DOMAIN}'","password"=>bcrypt("YourPassword123!"),"email_verified_at"=>now(),"is_platform_admin"=>true]);'
echo ""
print_msg "For SSL renewal, run:" "$WHITE"
echo "  certbot renew && cp /etc/letsencrypt/live/${DOMAIN}/*.pem $APP_DIR/storage/ssl/ && docker compose -f $APP_DIR/docker-compose.production.yml restart nginx"
echo ""