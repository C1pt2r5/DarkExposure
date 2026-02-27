#!/bin/bash
# =============================================================================
# DarkExposure - Production Deployment Script
# Zero-downtime deployment with automatic rollback
# =============================================================================

set -euo pipefail

# Configuration
PROJECT_DIR="/opt/darkexposure"
COMPOSE_FILE="docker-compose.production.yml"
VERSION="${VERSION:-$(git rev-parse --short HEAD)}"
BACKUP_DIR="/opt/darkexposure/backups"
LOG_FILE="/var/log/darkexposure/deploy_${VERSION}.log"
REGISTRY="${REGISTRY:-ghcr.io}"
IMAGE_PREFIX="${IMAGE_PREFIX:-darkexposure}"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Logging
exec > >(tee -a "$LOG_FILE") 2>&1

log() {
    echo -e "[$(date '+%Y-%m-%d %H:%M:%S')] $1"
}

log_success() {
    echo -e "${GREEN}[$(date '+%Y-%m-%d %H:%M:%S')] ✓ $1${NC}"
}

log_error() {
    echo -e "${RED}[$(date '+%Y-%m-%d %H:%M:%S')] ✗ $1${NC}"
}

log_warning() {
    echo -e "${YELLOW}[$(date '+%Y-%m-%d %H:%M:%S')] ⚠ $1${NC}"
}

# ─────────────────────────────────────────────────────────────────────────────
# Pre-flight checks
# ─────────────────────────────────────────────────────────────────────────────
preflight_checks() {
    log "Running pre-flight checks..."
    
    # Check if Docker is running
    if ! docker info > /dev/null 2>&1; then
        log_error "Docker is not running"
        exit 1
    fi
    log_success "Docker is running"
    
    # Check if Docker Compose is installed
    if ! command -v docker-compose &> /dev/null && ! docker compose version &> /dev/null; then
        log_error "Docker Compose is not installed"
        exit 1
    fi
    log_success "Docker Compose is available"
    
    # Check if .env.production exists
    if [ ! -f ".env.production" ]; then
        log_error ".env.production file not found"
        exit 1
    fi
    log_success "Environment file found"
    
    # Check if we're in the project directory
    if [ ! -f "$COMPOSE_FILE" ]; then
        log_error "docker-compose.production.yml not found"
        exit 1
    fi
    log_success "Docker Compose file found"
    
    # Check Git status
    if [ -d ".git" ]; then
        if [ -n "$(git status --porcelain)" ]; then
            log_warning "Uncommitted changes detected"
        fi
    fi
    
    # Check disk space
    DISK_USAGE=$(df -h . | awk 'NR==2 {print $5}' | sed 's/%//')
    if [ "$DISK_USAGE" -gt 90 ]; then
        log_error "Disk usage is ${DISK_USAGE}% - cleanup required"
        exit 1
    fi
    log_success "Disk usage: ${DISK_USAGE}%"
    
    # Check required environment variables
    REQUIRED_VARS=("APP_KEY" "DB_PASSWORD" "REDIS_PASSWORD" "MEILISEARCH_KEY")
    for var in "${REQUIRED_VARS[@]}"; do
        if [ -z "${!var:-}" ]; then
            log_error "Required environment variable $var is not set"
            exit 1
        fi
    done
    log_success "Required environment variables are set"
    
    log_success "Pre-flight checks passed"
}

# ─────────────────────────────────────────────────────────────────────────────
# Backup before deployment
# ─────────────────────────────────────────────────────────────────────────────
backup_before_deploy() {
    log "Creating pre-deployment backup..."
    
    mkdir -p "$BACKUP_DIR"
    
    # Backup database
    ./infrastructure/backup/backup-database.sh
    
    # Backup current .env
    if [ -f ".env.production" ]; then
        cp .env.production "${BACKUP_DIR}/.env.production.${VERSION}.bak"
    fi
    
    # Backup current docker-compose state
    docker-compose -f "$COMPOSE_FILE" ps > "${BACKUP_DIR}/containers_${VERSION}.txt" 2>/dev/null || true
    
    log_success "Pre-deployment backup complete"
}

# ─────────────────────────────────────────────────────────────────────────────
# Pull latest images
# ─────────────────────────────────────────────────────────────────────────────
pull_images() {
    log "Pulling latest images..."
    
    # Login to registry if credentials available
    if [ -n "${REGISTRY_USER:-}" ] && [ -n "${REGISTRY_PASSWORD:-}" ]; then
        echo "$REGISTRY_PASSWORD" | docker login "$REGISTRY" -u "$REGISTRY_USER" --password-stdin
        log_success "Logged into registry"
    fi
    
    # Pull all images with version tag
    IMAGES=("app" "nginx" "tor" "screenshot")
    
    for image in "${IMAGES[@]}"; do
        log "Pulling ${REGISTRY}/${IMAGE_PREFIX}/${image}:${VERSION}..."
        docker pull "${REGISTRY}/${IMAGE_PREFIX}/${image}:${VERSION}" || {
            log_warning "Image ${image}:${VERSION} not found, using latest"
            docker pull "${REGISTRY}/${IMAGE_PREFIX}/${image}:latest"
        }
    done
    
    # Tag images for docker-compose
    for image in "${IMAGES[@]}"; do
        docker tag "${REGISTRY}/${IMAGE_PREFIX}/${image}:${VERSION}" "darkexposure/${image}:${VERSION}" 2>/dev/null || true
        docker tag "${REGISTRY}/${IMAGE_PREFIX}/${image}:${VERSION}" "darkexposure/${image}:latest" 2>/dev/null || true
    done
    
    log_success "Images pulled and tagged"
}

# ─────────────────────────────────────────────────────────────────────────────
# Zero-downtime deployment
# ─────────────────────────────────────────────────────────────────────────────
zero_downtime_deploy() {
    log "Starting zero-downtime deployment..."
    
    # Export version for docker-compose
    export VERSION
    
    # Stop scheduler during deployment
    log "Pausing scheduler..."
    docker-compose -f "$COMPOSE_FILE" stop scheduler 2>/dev/null || true
    
    # Deploy in rolling update fashion
    # 1. First, scale up new containers alongside old ones
    log "Starting new application containers..."
    docker-compose -f "$COMPOSE_FILE" up -d --scale app=6 --no-recreate app || {
        log_error "Failed to start new containers"
        rollback
        exit 1
    }
    
    # 2. Wait for new containers to be healthy
    log "Waiting for new containers to be healthy..."
    sleep 10
    
    for i in {1..30}; do
        HEALTHY=$(docker-compose -f "$COMPOSE_FILE" ps app 2>/dev/null | grep -c "healthy" || echo "0")
        if [ "$HEALTHY" -ge 3 ]; then
            log_success "New containers are healthy"
            break
        fi
        if [ $i -eq 30 ]; then
            log_error "Timeout waiting for healthy containers"
            rollback
            exit 1
        fi
        sleep 5
    done
    
    # 3. Deploy nginx with new config
    log "Updating nginx..."
    docker-compose -f "$COMPOSE_FILE" up -d --force-recreate nginx
    
    # 4. Deploy other services
    log "Updating other services..."
    docker-compose -f "$COMPOSE_FILE" up -d \
        horizon \
        scheduler \
        python-screenshot
    
    # 5. Scale down old containers
    log "Scaling down old containers..."
    docker-compose -f "$COMPOSE_FILE" up -d --scale app=3
    
    # 6. Wait for stability
    log "Waiting for deployment to stabilize..."
    sleep 30
    
    log_success "Zero-downtime deployment complete"
}

# ─────────────────────────────────────────────────────────────────────────────
# Run migrations
# ─────────────────────────────────────────────────────────────────────────────
run_migrations() {
    log "Running database migrations..."
    
    # Run migrations in a separate container to avoid blocking
    docker-compose -f "$COMPOSE_FILE" run --rm \
        -e APP_ENV=production \
        app php artisan migrate --force --no-interaction
    
    if [ $? -ne 0 ]; then
        log_error "Migrations failed"
        rollback
        exit 1
    fi
    
    log_success "Migrations complete"
}

# ─────────────────────────────────────────────────────────────────────────────
# Clear caches
# ─────────────────────────────────────────────────────────────────────────────
clear_caches() {
    log "Clearing application caches..."
    
    # Clear Laravel caches
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan cache:clear || true
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan config:clear || true
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan route:clear || true
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan view:clear || true
    
    # Warm cache
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan config:cache || true
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan route:cache || true
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan view:cache || true
    
    # Clear OPcache
    docker-compose -f "$COMPOSE_FILE" exec -T app php artisan opcache:clear || true
    
    log_success "Caches cleared and warmed"
}

# ─────────────────────────────────────────────────────────────────────────────
# Health checks
# ─────────────────────────────────────────────────────────────────────────────
health_check() {
    log "Running health checks..."
    
    # Check application health
    HTTP_CODE=$(curl -sf -o /dev/null -w "%{http_code}" http://localhost/health 2>/dev/null || echo "000")
    if [ "$HTTP_CODE" != "200" ]; then
        log_error "Application health check failed (HTTP $HTTP_CODE)"
        rollback
        exit 1
    fi
    log_success "Application health check passed"
    
    # Check Horizon status
    HORIZON_STATUS=$(docker-compose -f "$COMPOSE_FILE" exec -T horizon php artisan horizon:status 2>/dev/null || echo "inactive")
    if [[ "$HORIZON_STATUS" != *"running"* ]]; then
        log_warning "Horizon status: $HORIZON_STATUS"
    else
        log_success "Horizon is running"
    fi
    
    # Check database connectivity
    docker-compose -f "$COMPOSE_FILE" exec -T postgres pg_isready -U darkexposure_user -d darkexposure > /dev/null
    if [ $? -eq 0 ]; then
        log_success "Database is accessible"
    else
        log_error "Database connectivity check failed"
        rollback
        exit 1
    fi
    
    # Check Redis connectivity
    docker-compose -f "$COMPOSE_FILE" exec -T redis redis-cli ping > /dev/null
    if [ $? -eq 0 ]; then
        log_success "Redis is accessible"
    else
        log_error "Redis connectivity check failed"
        exit 1
    fi
    
    log_success "All health checks passed"
}

# ─────────────────────────────────────────────────────────────────────────────
# Rollback
# ─────────────────────────────────────────────────────────────────────────────
rollback() {
    log_error "Initiating rollback..."
    
    PREVIOUS_VERSION=$(git rev-parse HEAD~1 2>/dev/null || echo "latest")
    
    # Restore previous .env if exists
    if [ -f "${BACKUP_DIR}/.env.production.${PREVIOUS_VERSION}.bak" ]; then
        cp "${BACKUP_DIR}/.env.production.${PREVIOUS_VERSION}.bak" .env.production
    fi
    
    # Pull previous images
    export VERSION=$PREVIOUS_VERSION
    docker-compose -f "$COMPOSE_FILE" pull --ignore-pull-failures
    
    # Restart with previous version
    docker-compose -f "$COMPOSE_FILE" up -d --force-recreate
    
    log_warning "Rollback to ${PREVIOUS_VERSION} initiated"
    
    # Send alert
    send_notification "Deployment rolled back to ${PREVIOUS_VERSION}" "error"
}

# ─────────────────────────────────────────────────────────────────────────────
# Cleanup
# ─────────────────────────────────────────────────────────────────────────────
cleanup() {
    log "Cleaning up old images and containers..."
    
    # Remove dangling images
    docker image prune -f
    
    # Remove old containers
    docker container prune -f
    
    # Keep only last 5 versions of images
    for image in app nginx tor screenshot; do
        IMAGES=$(docker images "darkexposure/${image}" --format "{{.Tag}}" | sort -r | tail -n +6)
        for img in $IMAGES; do
            docker rmi "darkexposure/${image}:${img}" 2>/dev/null || true
        done
    done
    
    log_success "Cleanup complete"
}

# ─────────────────────────────────────────────────────────────────────────────
# Notification
# ─────────────────────────────────────────────────────────────────────────────
send_notification() {
    MESSAGE="${1:-Deployment complete}"
    STATUS="${2:-success}"
    
    if [ -n "${TELEGRAM_BOT_TOKEN:-}" ] && [ -n "${TELEGRAM_CHAT_ID:-}" ]; then
        if [ "$STATUS" = "success" ]; then
            EMOJI="✅"
        else
            EMOJI="❌"
        fi
        
        curl -s -X POST "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage" \
            -d chat_id="${TELEGRAM_CHAT_ID}" \
            -d text="${EMOJI} DarkExposure Deployment%0A%0AVersion: ${VERSION}%0AStatus: ${MESSAGE}" \
            > /dev/null
    fi
    
    if [ -n "${SLACK_WEBHOOK:-}" ]; then
        curl -s -X POST "${SLACK_WEBHOOK}" \
            -H 'Content-Type: application/json' \
            -d "{\"text\":\"${EMOJI} DarkExposure Deployment - Version: ${VERSION} - ${MESSAGE}\"}" \
            > /dev/null
    fi
}

# ─────────────────────────────────────────────────────────────────────────────
# Main deployment flow
# ─────────────────────────────────────────────────────────────────────────────
main() {
    log "========================================"
    log "DarkExposure Deployment v${VERSION}"
    log "========================================"
    
    # Ensure log directory exists
    mkdir -p /var/log/darkexposure
    
    # Run deployment steps
    preflight_checks
    backup_before_deploy
    pull_images
    run_migrations
    zero_downtime_deploy
    clear_caches
    health_check
    cleanup
    
    log_success "========================================"
    log_success "Deployment completed successfully!"
    log_success "Version: ${VERSION}"
    log_success "========================================"
    
    send_notification "Deployment completed successfully" "success"
    
    exit 0
}

# Run main function
main "$@"