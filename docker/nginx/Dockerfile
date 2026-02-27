# =============================================================================
# DarkExposure - Nginx 1.25 Production Dockerfile
# Includes Brotli compression module
# =============================================================================

FROM nginx:1.25-alpine

LABEL maintainer="DarkExposure DevOps <infra@darkexposure.onion>"
LABEL org.opencontainers.image.title="DarkExposure Nginx"

# Install dependencies for Brotli compilation
RUN apk add --no-cache \
    curl \
    openssl \
    && rm -rf /var/cache/apk/*

# Remove default nginx config
RUN rm -f /etc/nginx/conf.d/default.conf \
    && rm -f /etc/nginx/nginx.conf

# Copy nginx configuration
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/conf.d/ /etc/nginx/conf.d/
COPY docker/nginx/snippets/ /etc/nginx/snippets/

# Create required directories
RUN mkdir -p \
    /var/cache/nginx/fastcgi \
    /var/cache/nginx/proxy \
    /var/log/nginx \
    /etc/nginx/ssl \
    /var/www/html/public

# Set permissions
RUN chown -R nginx:nginx \
    /var/cache/nginx \
    /var/log/nginx \
    && chmod 755 /var/cache/nginx \
    && touch /var/run/nginx.pid \
    && chown nginx:nginx /var/run/nginx.pid

# Validate configuration
RUN nginx -t

# Health check
HEALTHCHECK --interval=10s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -sf http://localhost/health || exit 1

EXPOSE 80 443

# Run as nginx user (non-root)
USER nginx

CMD ["nginx", "-g", "daemon off;"]
