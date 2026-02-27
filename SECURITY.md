# DarkExposure Security Documentation

## Overview

DarkExposure implements enterprise-grade security measures for SOC2, GDPR, ISO 27001, and PCI-DSS compliance. This document outlines our security architecture, policies, and procedures.

## Table of Contents

1. [Security Architecture](#security-architecture)
2. [Authentication & Authorization](#authentication--authorization)
3. [Data Protection](#data-protection)
4. [Infrastructure Security](#infrastructure-security)
5. [Compliance](#compliance)
6. [Incident Response](#incident-response)
7. [Security Headers](#security-headers)
8. [API Security](#api-security)

---

## Security Architecture

### Defense in Depth

We implement multiple layers of security:

1. **Network Layer**: Firewall rules, rate limiting, DDoS protection
2. **Application Layer**: Input validation, output encoding, CSRF protection
3. **Data Layer**: Encryption at rest, field-level encryption, crypto-shredding
4. **Infrastructure Layer**: Container security, secrets management, audit logging

### Zero Trust Model

- All requests are authenticated and authorized
- No implicit trust based on network location
- All data is encrypted in transit and at rest
- All access is logged and monitored

---

## Authentication & Authorization

### Password Policy (NIST 800-63B Compliant)

| Requirement | Value |
|-------------|-------|
| Minimum Length | 12 characters |
| Maximum Length | 128 characters |
| Hash Algorithm | Argon2id |
| Memory Cost | 64MB |
| Time Cost | 4 iterations |
| Lockout Attempts | 5 |
| Lockout Duration | 15 minutes |

### Two-Factor Authentication

- **TOTP (RFC 6238)**: Google Authenticator, Authy compatible
- **Backup Codes**: 8 single-use codes, Argon2id hashed
- **Enforced For**: Owner, Admin, Analyst roles
- **Remember Device**: 30 days optional

### Session Security

| Setting | Value |
|---------|-------|
| Lifetime | 2 hours |
| Absolute Timeout | 12 hours |
| SameSite | Strict |
| HttpOnly | Yes |
| Secure | Yes (HTTPS only) |
| Rotate on Login | Yes |

### JWT/API Token Security

| Setting | Value |
|---------|-------|
| Token Expiry | 90 days |
| Refresh Token Expiry | 365 days |
| Signature Algorithm | HS256 |
| Token Prefix | dx_ |
| Key Length | 32 bytes |

---

## Data Protection

### Encryption at Rest

- **Algorithm**: AES-256-GCM
- **Key Derivation**: HKDF-SHA256
- **Key Rotation**: Every 90 days
- **Field-Level**: Two-factor secrets, API tokens, sensitive metadata

### Encryption in Transit

- **TLS Version**: 1.3 minimum
- **Cipher Suites**: TLS_AES_256_GCM_SHA384, TLS_CHACHA20_POLY1305_SHA256
- **HSTS**: max-age=31536000; includeSubDomains; preload
- **Certificate**: Extended Validation (EV) SSL

### Data Anonymization

IP addresses are anonymized using:
- SHA-256 hashing with daily rotating salt
- Last octet masking for IPv4
- Last 64 bits zeroed for IPv6
- Retention: 24 hours for reverse lookup (incident response)

### Crypto-Shredding

When a record is deleted:
1. Derived encryption key is destroyed
2. Data becomes permanently unrecoverable
3. Operation logged in audit trail

---

## Infrastructure Security

### Container Security

- Base images: Distroless where possible
- No shell access in production containers
- Read-only root filesystem
- Non-root user execution
- Security contexts with minimal capabilities

### Network Security

```yaml
Ingress:
  - CloudFlare WAF
  - Rate limiting (100 req/min per IP)
  - Bot detection
  - Geo-blocking (configurable)

Egress:
  - Only necessary outbound connections
  - No direct database access from frontend
```

### Secrets Management

- Environment variables encrypted at rest
- Secrets rotated every 90 days
- No secrets in code repositories
- HashiCorp Vault integration ready

---

## Compliance

### SOC 2 Type II

| Trust Service Criteria | Status |
|------------------------|--------|
| Security | ✅ Implemented |
| Availability | ✅ Implemented |
| Confidentiality | ✅ Implemented |
| Processing Integrity | ✅ Implemented |
| Privacy | ✅ Implemented |

### GDPR

| Requirement | Implementation |
|-------------|----------------|
| Data Minimization | Only collect necessary data |
| Purpose Limitation | Documented in privacy policy |
| Storage Limitation | 90-day default retention |
| Right to Access | Data export endpoint |
| Right to Erasure | Crypto-shredding |
| Right to Portability | JSON/CSV export |
| Breach Notification | 72-hour automated process |

### PCI-DSS

- No credit card data stored
- Payment processing via Stripe
- PCI-DSS compliance through Stripe's certified processing

---

## Incident Response

### Severity Levels

| Level | Description | Response Time |
|-------|-------------|---------------|
| Critical | Data breach, system compromise | 5 minutes |
| High | Security vulnerability active exploit | 15 minutes |
| Medium | Suspicious activity, policy violation | 1 hour |
| Low | Minor security issues | 4 hours |

### Response Process

1. **Detection**: Automated monitoring + manual reports
2. **Analysis**: Security team triage
3. **Containment**: Isolate affected systems
4. **Eradication**: Remove threat, patch vulnerabilities
5. **Recovery**: Restore services, verify integrity
6. **Post-Mortem**: Document lessons learned

### Breach Notification (GDPR Article 33)

- Supervisory authority notified within 72 hours
- Affected individuals notified if high risk
- Documentation maintained for 7 years

---

## Security Headers

All responses include:

```
Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
X-Frame-Options: DENY
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()
Cross-Origin-Embedder-Policy: require-corp
Cross-Origin-Opener-Policy: same-origin
Cross-Origin-Resource-Policy: same-origin
```

---

## API Security

### Rate Limiting

| Tier | Limit | Window |
|------|-------|--------|
| Free | 10 requests | 60 seconds |
| Basic | 60 requests | 60 seconds |
| Pro | 300 requests | 60 seconds |
| Enterprise | Unlimited | - |

### Authentication Methods

1. **Bearer Token**: JWT tokens with scoped permissions
2. **API Key**: For server-to-server integrations
3. **HMAC Signature**: For webhook callbacks

### Webhook Security

- HMAC-SHA256 signature required
- Timestamp validation (5-minute tolerance)
- Nonce tracking prevents replay attacks

---

## Security Commands

```bash
# Run security audit
php artisan security:audit --notify

# Purge expired data (GDPR)
php artisan data:purge --dry-run

# Rotate encryption keys
php artisan encryption:rotate

# Generate security report
php artisan security:report --format=pdf
```

---

## Vulnerability Reporting

**Please report security vulnerabilities to:**

- Email: security@darkexposure.onion
- PGP Key: [Available on request]
- Response Time: Within 24 hours
- Bounty Program: Active for critical vulnerabilities

---

## Security Contacts

| Role | Contact |
|------|---------|
| Security Team | security@darkexposure.onion |
| Data Protection Officer | dpo@darkexposure.onion |
| CTO | cto@darkexposure.onion |

---

## Document History

| Version | Date | Changes |
|---------|------|---------|
| 1.0.0 | 2026-02-20 | Initial release |

---

This document is reviewed quarterly and updated as security practices evolve.