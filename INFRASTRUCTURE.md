# DarkExposure Infrastructure Documentation

## Overview

This document provides comprehensive documentation for the DarkExposure production infrastructure, including deployment configurations, monitoring, security, and operational procedures.

## Architecture Summary

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                           DARKEXPOSURE ARCHITECTURE                         │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────┐     ┌─────────────┐     ┌─────────────────────────────┐   │
│  │   Client    │────▶│    Nginx    │────▶│   PHP-FPM Application      │   │
│  │  (Browser)  │     │  (Reverse   │     │   (Laravel + Vue.js)       │   │
│  │             │     │   Proxy)    │     │                             │   │
│  └─────────────┘     └──────┬──────┘     └──────────────┬──────────────┘   │
│                             │                           │                   │
│                             ▼                           ▼                   │
│  ┌─────────────┐     ┌─────────────┐     ┌─────────────────────────────┐   │
│  │    Tor      │────▶│   Onion     │     │      Service Layer          │   │
│  │   Network   │     │   Service   │     │  ┌───────┐ ┌───────┐       │   │
│  └─────────────┘     └─────────────┘     │  │Horizon│ │Python │       │   │
│                                          │  │(Queue)│ │(Screen)│      │   │
│                                          │  └───────┘ └───────┘       │   │
│                                          └─────────────────────────────┘   │
│                                                      │                      │
│  ┌────────────────────────────────────────────────────┼─────────────────┐  │
│  │                    DATA LAYER                       │                 │  │
│  │  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌───────▼───────┐       │  │
│  │  │PostgreSQL│  │  Redis   │  │Meilisearch│ │   Storage     │       │  │
│  │  │(Primary) │  │(Cache/Q) │  │(Search)   │ │  (MinIO/S3)   │       │  │
│  │  └──────────┘  └──────────┘  └──────────┘  └───────────────┘       │  │
│  └─────────────────────────────────────────────────────────────────────┘  │
│                                                                            │
│  ┌─────────────────────────────────────────────────────────────────────┐  │
│  │                   OBSERVABILITY STACK                                │  │
│  │  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌───────────────────┐   │  │
│  │  │Prometheus│  │  Grafana │  │   Loki   │  │   AlertManager    │   │  │
│  │  │(Metrics) │  │(Dashbrd) │  │ (Logs)   │  │   (Alerting)      │   │  │
│  │  └──────────┘  └──────────┘  └──────────┘  └───────────────────┘   │  │
│  └─────────────────────────────────────────────────────────────────────┘  │
│                                                                            │
└────────────────────────────────────────────────────────────────────────────┘
```

## Directory Structure

```
infrastructure/
├── backup/
│   └── backup-database.sh      # Automated database backup script
├── monitoring/
│   ├── prometheus/
│   │   ├── prometheus.yml      # Prometheus configuration
│   │   └── alerts.yml          # Alerting rules
│   └── grafana/
│       └── datasources.yml     # Grafana data sources
├── security/
│   └── fail2ban/
│       └── jail.local          # Fail2ban configuration
├── kubernetes/
│   ├── namespace.yaml          # Kubernetes namespace
│   └── app/
│       └── deployment.yaml     # Application deployment
└── ssl/
    └── certbot/                # SSL certificate management

docker/
├── app/
│   ├── Dockerfile              # PHP-FPM application image
│   ├── Dockerfile.dev          # Development image
│   ├── php.ini                 # PHP configuration
│   ├── php-fpm.conf            # PHP-FPM configuration
│   ├── supervisor.conf         # Process manager
│   ├── opcache.ini             # OPcache configuration
│   └── xdebug.ini              # Xdebug configuration
├── nginx/
│   ├── Dockerfile              # Nginx image
│   ├── nginx.conf              # Main Nginx configuration
│   ├── conf.d/
│   │   ├── default.conf        # Default site configuration
│   │   ├── onion.conf          # Tor hidden service config
│   │   ├── security-headers.conf
│   │   ├── rate-limit.conf
│   │   └── compression.conf
│   └── snippets/
│       ├── ssl-params.conf
│       └── proxy-params.conf
├── tor/
│   ├── Dockerfile              # Tor service image
│   └── torrc                   # Tor configuration
├── python/
│   ├── Dockerfile              # Python screenshot service
│   └── requirements.txt
├── postgres/
│   ├── Dockerfile              # PostgreSQL image
│   ├── postgresql.conf         # Database configuration
│   └── init-scripts/
│       └── 01-create-extensions.sql
├── redis/
│   ├── redis.conf              # Redis for queues
│   └── redis-cache.conf        # Redis for cache
└── meilisearch/
    └── config.toml             # Search engine config

scripts/
└── deploy.sh                   # Production deployment script

.github/
└── workflows/
    └── deploy-production.yml   # CI/CD pipeline
```

## Docker Services

### Application Stack

| Service | Description | Port | Resources |
|---------|-------------|------|-----------|
| `app` | PHP-FPM application | 9000 | 512Mi-2Gi RAM |
| `nginx` | Reverse proxy | 80, 443 | 128Mi-512Mi RAM |
| `horizon` | Laravel queue manager | 8000 | 256Mi-1Gi RAM |
| `scheduler` | Laravel scheduler | - | 128Mi-256Mi RAM |
| `python-screenshot` | Screenshot service | 5000 | 256Mi-1Gi RAM |

### Data Services

| Service | Description | Port | Resources |
|---------|-------------|------|-----------|
| `postgres` | Primary database | 5432 | 1Gi-4Gi RAM |
| `redis` | Cache & queues | 6379 | 256Mi-1Gi RAM |
| `redis-cache` | Application cache | 6380 | 128Mi-512Mi RAM |
| `meilisearch` | Search engine | 7700 | 256Mi-1Gi RAM |
| `minio` | Object storage | 9000, 9001 | 256Mi-1Gi RAM |

### Infrastructure Services

| Service | Description | Port | Resources |
|---------|-------------|------|-----------|
| `tor` | Tor hidden service | 9050, 9051 | 64Mi-128Mi RAM |
| `prometheus` | Metrics collection | 9090 | 256Mi-512Mi RAM |
| `grafana` | Monitoring dashboards | 3000 | 128Mi-256Mi RAM |
| `loki` | Log aggregation | 3100 | 256Mi-512Mi RAM |
| `alertmanager` | Alert routing | 9093 | 64Mi-128Mi RAM |

## Environment Configuration

### Required Environment Variables

```bash
# Application
APP_NAME=DarkExposure
APP_ENV=production
APP_KEY=base64:...
APP_URL=https://darkexposure.onion

# Database
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=darkexposure
DB_USERNAME=darkexposure_user
DB_PASSWORD=<secure-password>

# Redis
REDIS_HOST=redis
REDIS_PASSWORD=<secure-password>
REDIS_PORT=6379

# Meilisearch
MEILISEARCH_HOST=http://meilisearch:7700
MEILISEARCH_KEY=<secure-key>

# Tor Configuration
TOR_HIDDEN_SERVICE_PORT=80
TOR_CONTROL_PORT=9051
TOR_CONTROL_PASSWORD=<secure-password>

# Monitoring
PROMETHEUS_RETENTION=30d
GRAFANA_ADMIN_PASSWORD=<secure-password>

# Backup
S3_BUCKET=darkexposure-backups
S3_REGION=us-east-1
GPG_RECIPIENT=backup@darkexposure.onion

# Notifications
TELEGRAM_BOT_TOKEN=<token>
TELEGRAM_CHAT_ID=<chat-id>
SLACK_WEBHOOK=<webhook-url>
```

## Deployment

### Quick Start

```bash
# Clone repository
git clone https://github.com/your-org/darkexposure.git
cd darkexposure

# Copy environment file
cp .env.production.example .env.production

# Configure environment
vim .env.production

# Generate application key
docker-compose run --rm app php artisan key:generate

# Run migrations
docker-compose run --rm app php artisan migrate --force

# Start services
docker-compose -f docker-compose.production.yml up -d
```

### Production Deployment

```bash
# Using the deployment script
./scripts/deploy.sh

# Manual deployment
docker-compose -f docker-compose.production.yml pull
docker-compose -f docker-compose.production.yml up -d --no-recreate
docker-compose -f docker-compose.production.yml exec app php artisan migrate --force
docker-compose -f docker-compose.production.yml exec app php artisan config:cache
```

### Zero-Downtime Updates

The deployment script implements zero-downtime updates:

1. Pull new images
2. Scale up application containers
3. Wait for health checks
4. Update Nginx configuration
5. Scale down old containers
6. Run migrations
7. Clear caches

### Rollback

```bash
# Automatic rollback (handled by deploy script on failure)
# Manual rollback
docker-compose -f docker-compose.production.yml down
docker tag darkexposure/app:previous darkexposure/app:latest
docker-compose -f docker-compose.production.yml up -d
```

## Monitoring & Observability

### Prometheus Metrics

Access Prometheus at `http://prometheus:9090`

Key metrics monitored:
- HTTP request rates and latencies
- PHP-FPM pool status
- Database connection pools
- Redis memory usage
- Queue depth and processing rates
- Container resource usage

### Grafana Dashboards

Access Grafana at `http://grafana:3000`

Pre-configured dashboards:
- **Application Overview**: Request rates, error rates, response times
- **Infrastructure**: CPU, memory, disk, network
- **Database**: PostgreSQL metrics and query performance
- **Queue**: Horizon job processing metrics
- **Tor**: Hidden service status and circuit health

### Alerting Rules

Critical alerts are configured for:

| Alert | Severity | Threshold |
|-------|----------|-----------|
| HighErrorRate | Critical | >5% 5xx errors |
| ApplicationDown | Critical | No healthy instances |
| PostgreSQLDown | Critical | Database unreachable |
| RedisDown | Critical | Cache unreachable |
| QueueBacklog | Warning | >10,000 pending jobs |
| HighCPU | Warning | >80% for 10 min |
| HighMemory | Warning | >85% for 10 min |
| DiskSpaceLow | Critical | <10% free |
| SSLCertificateExpiring | Warning | <30 days |
| TorDown | Critical | Hidden service unreachable |

### Log Aggregation

Logs are collected via Loki and can be queried in Grafana:

```logql
# Application errors
{app="darkexposure"} |= "error"

# Nginx access logs
{job="nginx"} | json

# PHP errors
{job="app"} |= "PHP Fatal"
```

## Security Configuration

### Network Security

1. **Firewall Rules**: Only ports 80, 443, and Tor port are exposed
2. **Rate Limiting**: Configured per endpoint
3. **DDoS Protection**: Via Nginx rate limiting
4. **Fail2ban**: Brute force protection

### Application Security

1. **Security Headers**: CSP, X-Frame-Options, HSTS
2. **CORS**: Strict origin policies
3. **Input Validation**: Via Laravel validation
4. **SQL Injection Protection**: Parameterized queries
5. **XSS Protection**: Blade escaping + CSP

### Data Security

1. **Encryption at Rest**: Database encryption
2. **Encryption in Transit**: TLS 1.3
3. **Backup Encryption**: GPG encryption
4. **Zero-Log Policy**: No IP logging, anonymized data

### Tor Configuration

The Tor hidden service provides:
- Anonymous access
- End-to-end encryption
- No exit node exposure
- Onion address for hidden service

## Backup & Recovery

### Automated Backups

Backups run automatically:
- **Database**: Every 6 hours
- **Retention**: 30 days daily, 12 months monthly
- **Encryption**: GPG with recipient key
- **Storage**: S3 with IA storage class

### Manual Backup

```bash
# Run backup script
./infrastructure/backup/backup-database.sh

# Verify backup
gpg --decrypt backup.dump.gz.gpg | gzip -t
```

### Recovery Procedure

```bash
# 1. Stop application
docker-compose -f docker-compose.production.yml stop app horizon scheduler

# 2. Download backup from S3
aws s3 cp s3://darkexposure-backups/database/latest/darkexposure.dump.gz.gpg .

# 3. Decrypt backup
gpg --decrypt darkexposure.dump.gz.gpg > darkexposure.dump.gz

# 4. Decompress
gunzip darkexposure.dump.gz

# 5. Restore database
docker-compose -f docker-compose.production.yml exec -T postgres \
    pg_restore -U darkexposure_user -d darkexposure darkexposure.dump

# 6. Start application
docker-compose -f docker-compose.production.yml start app horizon scheduler

# 7. Clear caches
docker-compose -f docker-compose.production.yml exec app php artisan cache:clear
```

## Scaling

### Horizontal Scaling

```bash
# Scale application containers
docker-compose -f docker-compose.production.yml up -d --scale app=5

# Scale queue workers
docker-compose -f docker-compose.production.yml up -d --scale horizon=3
```

### Kubernetes Scaling

Deploy to Kubernetes:

```bash
# Create namespace
kubectl apply -f infrastructure/kubernetes/namespace.yaml

# Deploy application
kubectl apply -f infrastructure/kubernetes/app/deployment.yaml

# Scale replicas
kubectl scale deployment darkexposure-app --replicas=5 -n darkexposure
```

### Auto-scaling Configuration

The Horizontal Pod Autoscaler (HPA) automatically scales based on:
- CPU utilization > 70%
- Memory utilization > 80%
- Min replicas: 3
- Max replicas: 10

## Troubleshooting

### Common Issues

#### Application not responding

```bash
# Check container status
docker-compose -f docker-compose.production.yml ps

# Check logs
docker-compose -f docker-compose.production.yml logs app

# Check health endpoint
curl http://localhost/health
```

#### Database connection errors

```bash
# Check PostgreSQL status
docker-compose -f docker-compose.production.yml exec postgres pg_isready

# Check connections
docker-compose -f docker-compose.production.yml exec postgres \
    psql -c "SELECT count(*) FROM pg_stat_activity;"
```

#### Queue not processing

```bash
# Check Horizon status
docker-compose -f docker-compose.production.yml exec horizon php artisan horizon:status

# Restart Horizon
docker-compose -f docker-compose.production.yml restart horizon
```

#### Tor hidden service unreachable

```bash
# Check Tor logs
docker-compose -f docker-compose.production.yml logs tor

# Verify hidden service
docker-compose -f docker-compose.production.yml exec tor cat /var/lib/tor/hidden_service/hostname
```

### Debug Mode

Enable debug mode temporarily:

```bash
# Set debug mode
docker-compose -f docker-compose.production.yml exec app php artisan config:set app.debug true

# Disable debug mode after debugging
docker-compose -f docker-compose.production.yml exec app php artisan config:set app.debug false
```

## Maintenance

### Regular Tasks

| Task | Frequency | Command |
|------|-----------|---------|
| Log rotation | Daily | Automatic via Docker |
| Database vacuum | Weekly | `VACUUM ANALYZE;` |
| Old backups cleanup | Daily | Automatic |
| Certificate renewal | Every 90 days | Automatic via Certbot |
| Security updates | Weekly | `apt update && apt upgrade` |

### Health Check Endpoints

- `/health` - Application health
- `/metrics` - Prometheus metrics
- `/horizon/stats` - Queue statistics

## Support

For infrastructure issues:
1. Check Grafana dashboards
2. Review Prometheus alerts
3. Query Loki logs
4. Consult this documentation

---

*Last updated: February 2026*