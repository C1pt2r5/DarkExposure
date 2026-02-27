# DarkExposure - Project Setup Summary

## ✅ What Has Been Created

This document summarizes everything that has been set up for the DarkExposure project.

## 📁 Project Structure

```
DarkExposure/
├── app/
│   ├── Jobs/
│   │   ├── ScrapeTargetJob.php          ✅ Tor-based scraping job
│   │   └── SendLeakAlertJob.php         ✅ Alert notification job
│   ├── Models/
│   │   ├── Client.php                   ✅ Client management
│   │   ├── Target.php                   ✅ Monitoring targets
│   │   ├── Leak.php                     ✅ Discovered leaks
│   │   ├── LeakSnapshot.php             ✅ Screenshots/HTML
│   │   ├── LeakAttachment.php           ✅ File attachments
│   │   └── AlertLog.php                 ✅ Alert tracking
│   └── Providers/
│       └── AppServiceProvider.php       ✅ Tor HTTP macro
├── bootstrap/
│   └── app.php                          ✅ Laravel 11 bootstrap
├── config/
│   ├── horizon.php                      ✅ Queue configuration
│   └── services.php                     ✅ Tor proxy config
├── database/
│   └── migrations/
│       ├── 2024_01_01_000001_create_clients_table.php           ✅
│       ├── 2024_01_01_000002_create_targets_table.php           ✅
│       ├── 2024_01_01_000003_create_leaks_table.php             ✅
│       ├── 2024_01_01_000004_create_leak_snapshots_table.php    ✅
│       ├── 2024_01_01_000005_create_leak_attachments_table.php  ✅
│       └── 2024_01_01_000006_create_alert_logs_table.php        ✅
├── .env.example                         ✅ Environment template
├── .gitignore                           ✅ Git ignore rules
├── artisan                              ✅ CLI entry point
├── composer.json                        ✅ PHP dependencies
├── package.json                         ✅ Node dependencies
├── tailwind.config.js                   ✅ Dark theme config
├── tsconfig.json                        ✅ TypeScript config
├── tsconfig.node.json                   ✅ Vite TS config
├── vite.config.ts                       ✅ Vite configuration
├── setup.ps1                            ✅ Setup script
├── README.md                            ✅ Full documentation
└── QUICKSTART.md                        ✅ Quick start guide
```

## 🎯 Core Features Implemented

### 1. ✅ Tor Proxy Integration
- **Location**: `app/Providers/AppServiceProvider.php`
- **Usage**: `Http::tor()->get('http://example.onion')`
- **Features**:
  - SOCKS5 proxy on 127.0.0.1:9050
  - Realistic Firefox browser headers
  - Configurable timeout (60s default)
  - SSL verification disabled for .onion sites
  - Can be toggled via `TOR_ENABLED` env variable

### 2. ✅ Database Schema (PostgreSQL)
All 6 tables with relationships:
- **clients** - Customer management
- **targets** - Monitoring targets (domains, emails, keywords, IPs, usernames)
- **leaks** - Discovered data breaches with full-text search
- **leak_snapshots** - Screenshots and HTML archives
- **leak_attachments** - Leaked files and archives
- **alert_logs** - Notification tracking

**Special Features**:
- PostgreSQL full-text search on leaks table
- SHA256 hash-based deduplication
- Soft deletes on main tables
- Comprehensive indexes for performance
- JSON metadata columns for flexibility

### 3. ✅ Queue System (Redis + Horizon)
- **Config**: `config/horizon.php`
- **Queues**:
  - `scraping` - Long-running scraping jobs (5min timeout)
  - `alerts` - Fast alert notifications (1min timeout)
  - `default` - General background jobs
- **Features**:
  - Auto-scaling in production (2-10 workers for scraping)
  - Job retry logic (3 attempts with backoff)
  - Separate supervisors per queue
  - Dashboard at `/horizon`

### 4. ✅ Models with Relationships
All models include:
- Eloquent relationships
- Query scopes for common filters
- Type casting for dates and JSON
- Soft deletes where appropriate
- Helper methods (file size formatting, URL generation)

### 5. ✅ Scraping Job System
**ScrapeTargetJob.php**:
- Routes requests through Tor
- Deduplication via SHA256 hashing
- Automatic severity calculation
- Snapshot capture
- Alert dispatching
- Retry logic with exponential backoff
- Comprehensive logging

**SendLeakAlertJob.php**:
- Multi-channel support (email, Slack, webhook)
- Alert log tracking
- Status management (pending, sent, failed)
- Client status verification

### 6. ✅ Frontend Stack
- **Vue 3** with TypeScript
- **Inertia.js** for SPA experience
- **Tailwind CSS** with dark mode first design
- **Vite** for fast builds
- Custom dark theme colors
- Path aliases (`@/` for `resources/js/`)

### 7. ✅ FilamentPHP v3 Ready
- Configured in `composer.json`
- Dark theme support in Tailwind config
- Content paths configured
- Ready for admin panel scaffolding

## 🔧 Configuration Files

### Environment (.env.example)
Pre-configured with:
- PostgreSQL connection
- Redis for cache/sessions/queues
- S3 storage
- Tor proxy settings
- Horizon configuration
- Rate limiting options

### Composer Dependencies
- Laravel 11
- FilamentPHP v3.2
- Laravel Breeze
- Laravel Horizon
- Guzzle HTTP client
- Predis (Redis client)
- AWS S3 Flysystem
- Inertia.js

### NPM Dependencies
- Vue 3
- TypeScript
- Vite
- Tailwind CSS
- Inertia.js Vue adapter
- Autoprefixer

## 📝 Documentation

### README.md
- Complete feature list
- Tech stack overview
- Prerequisites for Windows/Linux
- Step-by-step installation
- Usage examples
- Project structure
- Database schema
- Security considerations
- Production deployment guide
- Troubleshooting section

### QUICKSTART.md
- Beginner-friendly guide
- Detailed Windows installation
- Laravel Herd option
- Manual installation option
- Database setup
- S3 configuration options
- Testing Tor connection
- Common troubleshooting

### setup.ps1
PowerShell script that:
- Checks prerequisites (PHP, Composer, Node)
- Installs Composer dependencies
- Installs NPM dependencies
- Creates .env file
- Generates app key
- Shows next steps

## 🚀 What You Need to Do Next

### 1. Install Prerequisites
Choose one:
- **Easy**: Install Laravel Herd (includes everything)
- **Manual**: Install PHP, Composer, Node.js, PostgreSQL, Redis, Tor

### 2. Run Setup
```powershell
cd F:\Resume\ninor_project\Clone\DarkExposure
.\setup.ps1
```

### 3. Configure Environment
Edit `.env` with your:
- PostgreSQL credentials
- Redis connection (if not default)
- S3 credentials (or use local storage for testing)
- Tor settings (default should work)

### 4. Run Migrations
```powershell
php artisan migrate
```

### 5. Install FilamentPHP
```powershell
composer require filament/filament:"^3.2" --optimize-autoloader
php artisan filament:install --panels
```

### 6. Install Breeze + Inertia
```powershell
composer require laravel/breeze
php artisan breeze:install vue --typescript --dark
```

### 7. Create Admin User
```powershell
php artisan make:filament-user
```

### 8. Start Services
```powershell
# Terminal 1
php artisan serve

# Terminal 2
php artisan horizon

# Terminal 3
npm run dev
```

## ⚠️ Important Notes

### What's NOT Included (Requires Composer Install)
These will be installed when you run `composer install`:
- Laravel framework files
- Vendor packages
- FilamentPHP files (requires separate install)
- Breeze scaffolding (requires separate install)

### What IS Included
- Complete project structure
- All custom models and jobs
- All migrations
- Configuration files
- Documentation
- Setup scripts

### Why Some Commands Won't Work Yet
Commands like `php artisan migrate` won't work until you:
1. Install PHP and Composer
2. Run `composer install`
3. Configure `.env` with database credentials

## 🎨 Dark Theme Design

The project is configured with a dark-first design:
- Tailwind dark mode enabled
- Custom dark color palette
- FilamentPHP dark theme support
- Dark backgrounds: `#0f172a`, `#1e293b`, `#334155`

## 🔒 Security Features

- Tor anonymization for all external requests
- Realistic browser headers to avoid detection
- Rate limiting ready
- SSL verification configurable
- Hash-based deduplication
- Soft deletes for data retention
- Strong password requirements (via Breeze)

## 📊 Monitoring & Debugging

- **Horizon Dashboard**: Monitor queue jobs at `/horizon`
- **Logs**: `storage/logs/laravel.log`
- **Failed Jobs**: Tracked in Horizon
- **Alert Logs**: Tracked in `alert_logs` table
- **Job Metrics**: Available in Horizon

## 🎯 Use Cases

This platform is designed for:
1. **Security Research**: Monitor for data breaches
2. **Brand Protection**: Track unauthorized use of domains/emails
3. **Threat Intelligence**: Discover leaked credentials
4. **Compliance**: Monitor for data exposure
5. **Incident Response**: Early detection of security incidents

## 📞 Support Resources

- **Laravel Docs**: https://laravel.com/docs/11.x
- **FilamentPHP Docs**: https://filamentphp.com/docs/3.x
- **Horizon Docs**: https://laravel.com/docs/11.x/horizon
- **Tor Project**: https://www.torproject.org/
- **PostgreSQL Docs**: https://www.postgresql.org/docs/

## ✨ Next Development Steps

After setup, consider adding:
1. **Filament Resources** for CRUD operations
2. **Custom scrapers** for specific dark web sites
3. **Screenshot capture** using Puppeteer/Playwright
4. **Email templates** for leak alerts
5. **Slack/Discord** webhook integration
6. **API endpoints** for external integrations
7. **Scheduled tasks** for automatic target checking
8. **IP rotation** for enhanced anonymity
9. **Machine learning** for severity classification
10. **Export functionality** for reports

---

**Project Status**: ✅ Structure Complete - Ready for Installation

**Created**: 2026-02-11
**Laravel Version**: 11.x
**PHP Version**: 8.2+
**FilamentPHP Version**: 3.2+
