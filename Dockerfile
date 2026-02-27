FROM php:8.3-fpm

# Set working directory
WORKDIR /var/www/html

# Install system dependencies (Debian-based)
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    libpng-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    python3 \
    python3-pip \
    tesseract-ocr \
    ca-certificates \
 && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_pgsql bcmath gd zip intl pcntl

# Install Python dependencies for the monitoring scripts
COPY requirements.txt .
RUN pip3 install --break-system-packages --no-cache-dir -r requirements.txt

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy files
COPY . .

# Permissions for Laravel
RUN mkdir -p storage bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
