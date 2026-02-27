# DarkExposure - Production Deployment Guide

## Server Requirements

- **OS**: Ubuntu 22.04 LTS or similar Linux distribution
- **RAM**: Minimum 4GB (8GB recommended)
- **Storage**: Minimum 50GB SSD
- **CPU**: 2+ cores recommended
- **Software**: Docker, Docker Compose, Git

## Step 1: Prepare Your Server

### 1.1 Connect to your server
```bash
ssh root@your-server-ip
```

### 1.2 Update system and install dependencies
```bash
apt update && apt upgrade -y
apt install -y curl git ufw fail2ban
```

### 1.3 Install Docker
```bash
curl -fsSL https://get.docker.com | sh
usermod -aG docker $USER
```

### 1.4 Configure Firewall
```bash
ufw allow 22/tcp    # SSH
ufw allow 80/tcp    # HTTP
ufw allow 443/tcp   # HTTPS
ufw allow 8080/tcp  # Onion service (optional)
ufw enable
```

## Step 2: Clone and Configure

### 2.1 Clone the repository
```bash
cd /opt
git clone https://github.com/your-username/darkexposure.git
cd darkexposure
```

### 2.2 Create production environment file
```bash
cp .env.production.example .env
nano .env
```

### 2.3 Update these critical values in .env:
```env
APP_URL=https://your-domain.com
ONION_URL=http://your-onion-address.onion

# Database
DB_PASSWORD=YOUR_SECURE_DB_PASSWORD

# Redis
REDIS_PASSWORD=YOUR_SECURE_REDIS_PASSWORD

# Meilisearch
MEILISEARCH_KEY=YOUR_SECURE_MEILI_KEY

# Stripe (get from dashboard.stripe.com)
STRIPE_KEY=pk_live_xxx
STRIPE_SECRET=sk_live_xxx
STRIPE_WEBHOOK_SECRET=whsec_xxx

# AI Provider (get from console.x.ai)
GROK_API_KEY=your-grok-api-key

# Telegram Bot (get from @BotFather)
TELEGRAM_BOT_TOKEN=your-bot-token
TELEGRAM_CHAT_ID=your-chat-id
```

## Step 3: SSL Certificate Setup

### 3.1 Get SSL certificates (Let's Encrypt)
```bash
apt install -y certbot
certbot certonly --standalone -d your-domain.com
```

### 3.2 Copy certificates
```bash
mkdir -p storage/ssl
cp /etc/letsencrypt/live/your-domain.com/fullchain.pem storage/ssl/
cp /etc/letsencrypt/live/your-domain.com/privkey.pem storage/ssl/
chmod 600 storage/ssl/*.pem
```

## Step 4: Deploy

### 4.1 Build and start all services
```bash
docker compose -f docker-compose.production.yml up -d --build
```

### 4.2 Run migrations
```bash
docker compose -f docker-compose.production.yml exec app php artisan migrate --force
```

### 4.3 Generate application key
```bash
docker compose -f docker-compose.production.yml exec app php artisan key:generate
```

### 4.4 Optimize for production
```bash
docker compose -f docker-compose.production.yml exec app php artisan config:cache
docker compose -f docker-compose.production.yml exec app php artisan route:cache
docker compose -f docker-compose.production.yml exec app php artisan view:cache
```

### 4.5 Create admin user
```bash
docker compose -f docker-compose.production.yml exec app php artisan tinker
```
Then run:
```php
\App\Models\User::create([
    'name' => 'Admin',
    'email' => 'admin@your-domain.com',
    'password' => bcrypt('YourSecurePassword123!'),
    'email_verified_at' => now(),
    'is_platform_admin' => true
]);
```

## Step 5: Verify Deployment

### 5.1 Check all services are running
```bash
docker compose -f docker-compose.production.yml ps
```

### 5.2 Check logs
```bash
docker compose -f docker-compose.production.yml logs -f app
docker compose -f docker-compose.production.yml logs -f nginx
```

### 5.3 Test endpoints
- Main site: `https://your-domain.com`
- API: `https://your-domain.com/api`
- Admin: `https://your-domain.com/admin`
- Health: `https://your-domain.com/health`

## Step 6: Set Up Backups

### 6.1 Create backup cron job
```bash
crontab -e
```
Add:
```cron
0 2 * * * /opt/darkexposure/infrastructure/backup/backup-database.sh >> /var/log/darkexposure-backup.log 2>&1
```

## Step 7: Monitoring (Optional)

### 7.1 Enable monitoring profile
```bash
docker compose -f docker-compose.production.yml --profile monitoring up -d
```

### 7.2 Access monitoring
- Prometheus: `https://your-domain.com:9090`
- Grafana: `https://your-domain.com:3000`

## Tor Hidden Service Setup

### To enable Tor hidden service:

1. The Tor service is already configured in docker-compose
2. Get your .onion address:
```bash
docker compose -f docker-compose.production.yml exec tor cat /var/lib/tor/hidden_service/hostname
```

3. Update your .env with the onion address:
```env
ONION_URL=http://your-onion-address.onion
```

## Updating

### To update the application:
```bash
cd /opt/darkexposure
git pull origin main
docker compose -f docker-compose.production.yml up -d --build
docker compose -f docker-compose.production.yml exec app php artisan migrate --force
docker compose -f docker-compose.production.yml exec app php artisan config:cache
```

## Troubleshooting

### Common Issues

1. **Permission denied errors**
```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

2. **Database connection failed**
```bash
docker compose -f docker-compose.production.yml restart postgres
docker compose -f docker-compose.production.yml logs postgres
```

3. **Redis connection failed**
```bash
docker compose -f docker-compose.production.yml restart redis
```

4. **SSL certificate renewal**
```bash
certbot renew
cp /etc/letsencrypt/live/your-domain.com/*.pem storage/ssl/
docker compose -f docker-compose.production.yml restart nginx
```

## Security Checklist

- [ ] Change all default passwords
- [ ] Enable UFW firewall
- [ ] Configure fail2ban
- [ ] Set up SSL certificates
- [ ] Enable rate limiting (already configured)
- [ ] Set up automated backups
- [ ] Configure monitoring alerts
- [ ] Review security headers (already configured)
- [ ] Enable 2FA for admin accounts
- [ ] Set up log rotation