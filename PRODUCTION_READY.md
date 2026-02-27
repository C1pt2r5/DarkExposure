# DarkExposure - Production Deployment Guide

## Production Build Completed ✅

The DarkExposure project is now ready for production deployment.

### Build Artifacts

- **Frontend**: Built successfully
  - `dist/index.html` - Entry point
  - `dist/assets/index-*.css` - Stylesheets (48.99 kB gzipped: 8.80 kB)
  - `dist/assets/index-*.js` - JavaScript bundle (160.89 kB gzipped: 53.92 kB)

- **Backend**: Laravel PHP application ready
  - All migrations defined
  - Models, controllers, services implemented
  - Security middleware configured

### Prerequisites for Deployment

1. **Docker Desktop** must be running for containerized deployment
2. **Environment Variables** must be configured in `.env.production`:
   - Database credentials (PostgreSQL)
   - Redis configuration
   - Meilisearch settings
   - API keys (Stripe, AI providers, Telegram)
   - Tor configuration

### Quick Start Production Deployment

```bash
# 1. Start Docker Desktop

# 2. Build and start all services
docker compose -f docker-compose.production.yml up -d --build

# 3. Run database migrations
docker compose -f docker-compose.production.yml exec app php artisan migrate --force

# 4. Optimize Laravel for production
docker compose -f docker-compose.production.yml exec app php artisan config:cache
docker compose -f docker-compose.production.yml exec app php artisan route:cache
docker compose -f docker-compose.production.yml exec app php artisan view:cache

# 5. Generate application key (if not set)
docker compose -f docker-compose.production.yml exec app php artisan key:generate
```

### Services Deployed

| Service | Port | Description |
|---------|------|-------------|
| nginx | 80, 443, 8080 | Web server & reverse proxy |
| app | 9000 | PHP-FPM application |
| postgres | 5432 | PostgreSQL database |
| redis | 6379 | Queue & session storage |
| redis-cache | 6379 | Cache storage |
| meilisearch | 7700 | Search engine |
| tor | 9050 | Tor proxy for dark web access |
| python-screenshot | 5000 | Screenshot service |
| horizon | - | Queue manager |
| scheduler | - | Laravel scheduler |

### Production Architecture

```
                    ┌─────────────────┐
                    │   Internet      │
                    └────────┬────────┘
                             │
                    ┌────────▼────────┐
                    │     Nginx       │
                    │   (SSL/TLS)     │
                    └────────┬────────┘
                             │
              ┌──────────────┼──────────────┐
              │              │              │
     ┌────────▼────────┐     │     ┌────────▼────────┐
     │   PHP-FPM App   │     │     │  Static Assets  │
     │   (Laravel)     │     │     │   (Vue.js)      │
     └────────┬────────┘     │     └─────────────────┘
              │              │
    ┌─────────┼──────────────┼─────────┐
    │         │              │         │
┌───▼───┐ ┌───▼───┐    ┌────▼───┐ ┌───▼────┐
│Postgres│ │ Redis │    │MeiliSearch│ │  Tor  │
│   DB   │ │ Queue │    │  Search   │ │Proxy │
└────────┘ └───────┘    └───────────┘ └──────┘
```

### Security Features Enabled

- ✅ Security headers middleware
- ✅ Rate limiting (IP and user-based)
- ✅ CSRF protection
- ✅ Input sanitization
- ✅ 2FA enforcement capability
- ✅ Audit logging
- ✅ Clickjacking prevention
- ✅ Bot detection
- ✅ IP whitelisting for admin routes

### Monitoring Stack (Optional)

Enable with: `docker compose -f docker-compose.production.yml --profile monitoring up -d`

- **Prometheus**: Metrics collection (port 9090)
- **Grafana**: Visualization dashboard (port 3000)

### Health Checks

All services include health checks. Verify with:

```bash
docker compose -f docker-compose.production.yml ps
```

### Scaling

Scale application servers:

```bash
docker compose -f docker-compose.production.yml up -d --scale app=5
```

### Backup

Database backup script available at: `infrastructure/backup/backup-database.sh`

### Troubleshooting

1. **Docker not running**: Start Docker Desktop
2. **Port conflicts**: Check ports 80, 443, 5432, 6379, 7700 are available
3. **Permission issues**: Ensure proper file permissions on storage directories

### Production Environment Variables Required

See `.env.production` for all required variables. Key variables:

```env
APP_KEY=base64:...          # Generate with: php artisan key:generate
DB_PASSWORD=...             # Secure database password
REDIS_PASSWORD=...          # Secure Redis password
MEILISEARCH_KEY=...         # Meilisearch master key
STRIPE_KEY=...              # Stripe publishable key
STRIPE_SECRET=...           # Stripe secret key
```

### Support

For issues, check logs:

```bash
docker compose -f docker-compose.production.yml logs -f app
docker compose -f docker-compose.production.yml logs -f nginx