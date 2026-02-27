# =============================================================================
# DarkExposure - PostgreSQL 16 Production Dockerfile
# Optimized for JSONB + Full-Text Search
# =============================================================================

FROM postgres:16-alpine

LABEL maintainer="DarkExposure DevOps <infra@darkexposure.onion>"
LABEL org.opencontainers.image.title="DarkExposure PostgreSQL"

# Install additional tools
RUN apk add --no-cache \
    curl \
    jq \
    gzip \
    lz4 \
    zstd \
    && rm -rf /var/cache/apk/*

# Copy configuration
COPY docker/postgres/postgresql.conf /etc/postgresql/postgresql.conf
COPY docker/postgres/init-scripts/ /docker-entrypoint-initdb.d/

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD pg_isready -U $POSTGRES_USER -d $POSTGRES_DB || exit 1

# Use custom configuration
CMD ["postgres", "-c", "config_file=/etc/postgresql/postgresql.conf"]