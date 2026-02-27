# =============================================================================
# DarkExposure - Python Screenshot Service Dockerfile
# Flask + Selenium + OpenCV for dark web screenshot capture
# =============================================================================

FROM python:3.11-slim-bookworm

LABEL maintainer="DarkExposure DevOps <infra@darkexposure.onion>"
LABEL org.opencontainers.image.title="DarkExposure Screenshot Service"

# Install system dependencies for Selenium, OpenCV, and headless Chrome
RUN apt-get update && apt-get install -y --no-install-recommends \
    # Chrome dependencies
    wget \
    gnupg \
    ca-certificates \
    # Chrome
    chromium \
    chromium-driver \
    # OpenCV dependencies
    libgl1-mesa-glx \
    libglib2.0-0 \
    libsm6 \
    libxext6 \
    libxrender-dev \
    libgomp1 \
    # Image processing
    libjpeg-dev \
    libpng-dev \
    # Cleanup
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*

# Set Chrome binary location
ENV CHROME_BIN=/usr/bin/chromium
ENV CHROMIUM_FLAGS="--no-sandbox --disable-gpu --disable-dev-shm-usage --headless"

# Set working directory
WORKDIR /app

# Copy requirements first for caching
COPY docker/python/requirements.txt .

# Install Python dependencies
RUN pip install --no-cache-dir -r requirements.txt

# Copy application code
COPY app/Python/screenshot_service.py .
COPY app/Python/templates/ ./templates/

# Create non-root user
RUN useradd -m -u 1000 screenshot \
    && chown -R screenshot:screenshot /app

USER screenshot

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=3 \
    CMD curl -sf http://localhost:5000/health || exit 1

EXPOSE 5000

CMD ["python", "screenshot_service.py"]