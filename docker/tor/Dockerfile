# =============================================================================
# DarkExposure - Tor Hidden Service Dockerfile
# Provides SOCKS5 proxy and hidden service hosting
# =============================================================================

FROM alpine:3.19

LABEL maintainer="DarkExposure DevOps <infra@darkexposure.onion>"
LABEL org.opencontainers.image.title="DarkExposure Tor"

# Install Tor from official Tor Project repository
RUN apk add --no-cache \
    tor \
    torsocks \
    curl \
    bash \
    && rm -rf /var/cache/apk/*

# Create required directories
RUN mkdir -p \
    /var/lib/tor/hidden_service_main \
    /var/lib/tor/hidden_service_api \
    /var/lib/tor/hidden_service_admin \
    /var/log/tor \
    /run/tor

# Set permissions (Tor runs as tor user)
RUN chown -R tor:tor /var/lib/tor /var/log/tor /run/tor \
    && chmod 700 /var/lib/tor/hidden_service_main \
    && chmod 700 /var/lib/tor/hidden_service_api \
    && chmod 700 /var/lib/tor/hidden_service_admin

# Copy Tor configuration
COPY docker/tor/torrc /etc/tor/torrc

# Health check - verify Tor is running and SOCKS proxy works
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD curl -x socks5h://127.0.0.1:9050 -s https://check.torproject.org/ > /dev/null 2>&1 || exit 1

EXPOSE 9050 9051

USER tor

CMD ["tor", "-f", "/etc/tor/torrc"]