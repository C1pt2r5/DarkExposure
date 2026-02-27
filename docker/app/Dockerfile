# =============================================================================
# DarkExposure - Multi-Stage Production Dockerfile
# Laravel 11 + PHP 8.3-FPM + Alpine
# Zero-trust security: runs as non-root, minimal attack surface
# =============================================================================

# ─────────────────────────────────────────────────────────────────────────────
# STAGE 1: Composer dependencies
# ─────────────────────────────────────────────────────────────────────────────
FROM composer:2.7 AS composer

WORKDIR /app

COPY composer.json composer.lock ./

# Install production dependencies only, no scripts (run post-install manually)
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

COPY . .

# Generate optimized autoloader
RUN composer dump-autoload \
    --optimize \
    --classmap-authoritative \
    --no-dev

# ─────────────────────────────────────────────────────────────────────────────
# STAGE 2: Node.js frontend assets build
# ─────────────────────────────────────────────────────────────────────────────
FROM node:20-alpine AS node

WORKDIR /app

# Copy only dependency files first (layer caching)
COPY package.json package-lock.json ./

# Install exact versions from lockfile
RUN npm ci --only=production=false

# Copy source files
COPY resources/ resources/
COPY vite.config.ts ./
COPY tailwind.config.js ./
COPY postcss.config.js ./
COPY tsconfig.json ./
COPY tsconfig.node.json ./

# Build production assets
RUN npm run build

# ─────────────────────────────────────────────────────────────────────────────
# STAGE 3: Production PHP-FPM runtime
# ─────────────────────────────────────────────────────────────────────────────
FROM php:8.3-fpm-alpine3.19 AS production

# Labels for metadata
LABEL maintainer="DarkExposure DevOps <infra@darkexposure.onion>"
LABEL org.opencontainers.image.title="DarkExposure App"
LABEL org.opencontainers.image.description="Dark web monitoring platform - Laravel 11"
LABEL org.opencontainers.image.version="1.0.0"

# Install system dependencies
RUN apk add --no-cache \
    curl \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    oniguruma-dev \
    postgresql-dev \
    icu-dev \
    supervisor \
    shadow \
    && rm -rf /var/cache/apk/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        opcache \
        zip \
        gd \
        bcmath \
        intl \
        pcntl \
        sockets \
        exif \
    && pecl install redis-6.0.2 \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear

# Copy PHP configuration files
COPY docker/app/php.ini /usr/local/etc/php/php.ini
COPY docker/app/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/app/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/app/supervisor.conf /etc/supervisor/conf.d/supervisord.conf

# Set working directory
WORKDIR /var/www/html

# Copy application files from stages
COPY --from=composer /app/vendor /var/www/html/vendor
COPY --from=node /app/public/build /var/www/html/public/build
COPY . /var/www/html

# Create necessary directories
RUN mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

# Set proper permissions - www-data user (uid 82 in Alpine)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache \
    && chmod -R 644 /var/www/html/public \
    && find /var/www/html/public -type d -exec chmod 755 {} \;

# Remove sensitive files that should not be in image
RUN rm -f /var/www/html/.env \
    /var/www/html/.env.* \
    /var/www/html/docker-compose*.yml \
    /var/www/html/*.sh

# Security: run as non-root user
USER www-data

# Health check: verify PHP-FPM is responding
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD php artisan about --no-interaction 2>/dev/null || exit 1

EXPOSE 9000

CMD ["php-fpm"]
