#!/bin/bash
# =============================================================================
# DarkExposure - PostgreSQL Database Backup Script
# Automated backup with encryption and S3 upload
# =============================================================================

set -euo pipefail

# Configuration
BACKUP_DIR="/var/lib/postgresql/backups"
ARCHIVE_DIR="/var/lib/postgresql/archive"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
DATE=$(date +%Y-%m-%d)
DB_NAME="${DB_NAME:-darkexposure}"
DB_USER="${DB_USER:-darkexposure_user}"
DB_HOST="${DB_HOST:-postgres}"
S3_BUCKET="${S3_BUCKET:-darkexposure-backups}"
S3_REGION="${S3_REGION:-us-east-1}"
GPG_RECIPIENT="${GPG_RECIPIENT:-backup@darkexposure.onion}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
RETENTION_MONTHS="${RETENTION_MONTHS:-12}"

# Logging
LOG_FILE="/var/log/postgresql/backup_${TIMESTAMP}.log"
exec > >(tee -a "$LOG_FILE") 2>&1

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1"
}

log "Starting database backup..."

# ─────────────────────────────────────────────────────────────────────────────
# Pre-flight checks
# ─────────────────────────────────────────────────────────────────────────────
if ! command -v pg_dump &> /dev/null; then
    log "ERROR: pg_dump not found"
    exit 1
fi

if ! command -v gpg &> /dev/null; then
    log "ERROR: gpg not found"
    exit 1
fi

# Create backup directory if it doesn't exist
mkdir -p "$BACKUP_DIR"
mkdir -p "$ARCHIVE_DIR"

# ─────────────────────────────────────────────────────────────────────────────
# Database backup
# ─────────────────────────────────────────────────────────────────────────────
BACKUP_FILE="${BACKUP_DIR}/darkexposure_${TIMESTAMP}.dump"

log "Creating database dump: $BACKUP_FILE"

# Use pg_dump with custom format for better flexibility
pg_dump \
    -h "$DB_HOST" \
    -U "$DB_USER" \
    -d "$DB_NAME" \
    --format=custom \
    --compress=zstd:9 \
    --verbose \
    --no-owner \
    --no-privileges \
    --exclude-table-data='audit_logs' \
    --exclude-table-data='scrape_logs' \
    > "$BACKUP_FILE.tmp"

if [ $? -ne 0 ]; then
    log "ERROR: pg_dump failed"
    rm -f "$BACKUP_FILE.tmp"
    exit 1
fi

mv "$BACKUP_FILE.tmp" "$BACKUP_FILE"

log "Database dump created successfully"

# ─────────────────────────────────────────────────────────────────────────────
# Compress backup
# ─────────────────────────────────────────────────────────────────────────────
log "Compressing backup..."

COMPRESSED_FILE="${BACKUP_FILE}.gz"
gzip -c "$BACKUP_FILE" > "${COMPRESSED_FILE}.tmp"
mv "${COMPRESSED_FILE}.tmp" "$COMPRESSED_FILE"

log "Compression complete: $COMPRESSED_FILE"

# ─────────────────────────────────────────────────────────────────────────────
# Encrypt backup with GPG
# ─────────────────────────────────────────────────────────────────────────────
log "Encrypting backup..."

ENCRYPTED_FILE="${COMPRESSED_FILE}.gpg"
gpg \
    --trust-model always \
    --encrypt \
    --recipient "$GPG_RECIPIENT" \
    --output "$ENCRYPTED_FILE" \
    "$COMPRESSED_FILE"

if [ $? -ne 0 ]; then
    log "ERROR: Encryption failed"
    exit 1
fi

log "Encryption complete: $ENCRYPTED_FILE"

# Remove unencrypted files
rm -f "$BACKUP_FILE" "$COMPRESSED_FILE"

# ─────────────────────────────────────────────────────────────────────────────
# Calculate checksum
# ─────────────────────────────────────────────────────────────────────────────
CHECKSUM_FILE="${ENCRYPTED_FILE}.sha256"
sha256sum "$ENCRYPTED_FILE" > "$CHECKSUM_FILE"
log "Checksum: $(cat $CHECKSUM_FILE)"

# ─────────────────────────────────────────────────────────────────────────────
# Upload to S3
# ─────────────────────────────────────────────────────────────────────────────
if command -v aws &> /dev/null; then
    log "Uploading to S3..."
    
    S3_PATH="s3://${S3_BUCKET}/database/${DATE}"
    
    aws s3 cp "$ENCRYPTED_FILE" "${S3_PATH}/$(basename $ENCRYPTED_FILE)" \
        --storage-class STANDARD_IA \
        --region "$S3_REGION"
    
    aws s3 cp "$CHECKSUM_FILE" "${S3_PATH}/$(basename $CHECKSUM_FILE)" \
        --region "$S3_REGION"
    
    log "S3 upload complete"
else
    log "WARNING: AWS CLI not found, skipping S3 upload"
fi

# ─────────────────────────────────────────────────────────────────────────────
# Backup verification
# ─────────────────────────────────────────────────────────────────────────────
log "Verifying backup integrity..."

if gpg --decrypt "$ENCRYPTED_FILE" 2>/dev/null | gzip -t 2>/dev/null; then
    log "Backup integrity verified"
else
    log "ERROR: Backup integrity check failed"
    exit 1
fi

# ─────────────────────────────────────────────────────────────────────────────
# Cleanup old backups
# ─────────────────────────────────────────────────────────────────────────────
log "Cleaning up old backups..."

# Keep last N daily backups
find "$BACKUP_DIR" -name "*.gpg" -type f -mtime +${RETENTION_DAYS} -delete
find "$BACKUP_DIR" -name "*.sha256" -type f -mtime +${RETENTION_DAYS} -delete

# Keep monthly backups for N months (first backup of each month)
# This is a simplified approach - production would use more sophisticated logic

# Also cleanup old logs
find /var/log/postgresql -name "backup_*.log" -type f -mtime +7 -delete

log "Cleanup complete"

# ─────────────────────────────────────────────────────────────────────────────
# Record backup timestamp for monitoring
# ─────────────────────────────────────────────────────────────────────────────
echo "$(date +%s)" > "${BACKUP_DIR}/.last_backup_timestamp"

# ─────────────────────────────────────────────────────────────────────────────
# Send notification
# ─────────────────────────────────────────────────────────────────────────────
BACKUP_SIZE=$(du -h "$ENCRYPTED_FILE" | cut -f1)

if [ -n "${TELEGRAM_BOT_TOKEN:-}" ] && [ -n "${TELEGRAM_CHAT_ID:-}" ]; then
    curl -s -X POST "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/sendMessage" \
        -d chat_id="${TELEGRAM_CHAT_ID}" \
        -d text="✅ Database backup complete%0ASize: ${BACKUP_SIZE}%0AFile: $(basename $ENCRYPTED_FILE)" \
        > /dev/null
fi

log "Backup completed successfully!"
log "File: $ENCRYPTED_FILE"
log "Size: $BACKUP_SIZE"

exit 0