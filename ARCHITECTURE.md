# DarkExposure - System Architecture

## 🏗️ High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                         USER INTERFACE                          │
├─────────────────────────────────────────────────────────────────┤
│  Vue 3 + TypeScript + Inertia.js (Dark Theme)                  │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐         │
│  │ Main App     │  │ Admin Panel  │  │   Horizon    │         │
│  │ (Breeze)     │  │ (Filament)   │  │  Dashboard   │         │
│  └──────────────┘  └──────────────┘  └──────────────┘         │
└─────────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                      LARAVEL 11 BACKEND                         │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐         │
│  │   Models     │  │     Jobs     │  │  Providers   │         │
│  ├──────────────┤  ├──────────────┤  ├──────────────┤         │
│  │ • Client     │  │ • Scrape     │  │ • Tor HTTP   │         │
│  │ • Target     │  │   Target     │  │   Macro      │         │
│  │ • Leak       │  │ • Send       │  │              │         │
│  │ • Snapshot   │  │   Alert      │  │              │         │
│  │ • Attachment │  │              │  │              │         │
│  │ • AlertLog   │  │              │  │              │         │
│  └──────────────┘  └──────────────┘  └──────────────┘         │
└─────────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    QUEUE SYSTEM (HORIZON)                       │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐         │
│  │  Scraping    │  │    Alerts    │  │   Default    │         │
│  │   Queue      │  │    Queue     │  │    Queue     │         │
│  ├──────────────┤  ├──────────────┤  ├──────────────┤         │
│  │ 2-10 workers │  │ 1-5 workers  │  │ 1-3 workers  │         │
│  │ 5min timeout │  │ 1min timeout │  │ 1min timeout │         │
│  └──────────────┘  └──────────────┘  └──────────────┘         │
└─────────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                      DATA LAYER                                 │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐         │
│  │  PostgreSQL  │  │    Redis     │  │   S3 Storage │         │
│  ├──────────────┤  ├──────────────┤  ├──────────────┤         │
│  │ • Full-text  │  │ • Cache      │  │ • Screenshots│         │
│  │   search     │  │ • Sessions   │  │ • HTML files │         │
│  │ • Relations  │  │ • Queues     │  │ • Attachments│         │
│  │ • Indexes    │  │              │  │ • Archives   │         │
│  └──────────────┘  └──────────────┘  └──────────────┘         │
└─────────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    EXTERNAL SERVICES                            │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐         │
│  │  Tor Proxy   │  │  Dark Web    │  │    Email     │         │
│  ├──────────────┤  ├──────────────┤  ├──────────────┤         │
│  │ SOCKS5 Proxy │  │ .onion sites │  │ SMTP Server  │         │
│  │ 127.0.0.1    │  │ Forums       │  │ Alerts       │         │
│  │ Port 9050    │  │ Marketplaces │  │ Notifications│         │
│  └──────────────┘  └──────────────┘  └──────────────┘         │
└─────────────────────────────────────────────────────────────────┘
```

## 🔄 Data Flow

### 1. Target Monitoring Flow
```
User Creates Target
       ↓
Stored in Database
       ↓
Scheduled Job Dispatched
       ↓
ScrapeTargetJob → Tor Proxy → Dark Web
       ↓
Results Processed
       ↓
Leak Detected? → YES → Create Leak Record
       ↓                      ↓
       NO              Capture Snapshot
       ↓                      ↓
   End Job           Store in S3
                            ↓
                    Dispatch Alert Job
                            ↓
                    Send Notification
                            ↓
                    Log Alert
```

### 2. Request Flow (Tor Integration)
```
Application Code
       ↓
Http::tor()->get($url)
       ↓
Tor HTTP Macro (AppServiceProvider)
       ↓
Guzzle with SOCKS5 Proxy Config
       ↓
127.0.0.1:9050 (Tor SOCKS5)
       ↓
Tor Network
       ↓
.onion Site / Dark Web
       ↓
Response
       ↓
Application
```

### 3. Queue Processing Flow
```
Job Dispatched
       ↓
Redis Queue
       ↓
Horizon Supervisor
       ↓
Worker Process
       ↓
Job Execution
       ↓
Success? → YES → Mark Complete
       ↓              ↓
       NO         Log Success
       ↓
Retry (3 attempts)
       ↓
Failed → Log to failed_jobs
```

## 📊 Database Schema Relationships

```
┌─────────────┐
│   Client    │
│─────────────│
│ id          │◄──┐
│ name        │   │
│ email       │   │
│ status      │   │
└─────────────┘   │
                  │
                  │ 1:N
                  │
┌─────────────┐   │
│   Target    │   │
│─────────────│   │
│ id          │   │
│ client_id   │───┘
│ type        │◄──┐
│ value       │   │
│ keywords    │   │
└─────────────┘   │
                  │ 1:N
                  │
┌─────────────┐   │
│    Leak     │   │
│─────────────│   │
│ id          │   │
│ target_id   │───┘
│ source_url  │◄──┬──┐
│ title       │   │  │
│ severity    │   │  │
│ hash        │   │  │
└─────────────┘   │  │
                  │  │
        ┌─────────┘  │
        │ 1:N        │ 1:N
        │            │
┌─────────────┐  ┌─────────────┐
│LeakSnapshot │  │LeakAttach.  │
│─────────────│  │─────────────│
│ id          │  │ id          │
│ leak_id     │  │ leak_id     │
│ screenshot  │  │ file_path   │
│ html_content│  │ file_type   │
└─────────────┘  └─────────────┘

┌─────────────┐
│  AlertLog   │
│─────────────│
│ id          │
│ client_id   │───┐
│ leak_id     │   │
│ severity    │   │
│ status      │   │
└─────────────┘   │
                  │
                  └──► Links to Client & Leak
```

## 🔐 Security Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                      SECURITY LAYERS                            │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Layer 1: Authentication                                        │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │ • Laravel Breeze (Session-based)                         │  │
│  │ • FilamentPHP Admin Auth                                 │  │
│  │ • Strong Password Requirements                           │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                 │
│  Layer 2: Anonymity                                            │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │ • All External Requests via Tor                          │  │
│  │ • Realistic Browser Headers                              │  │
│  │ • No IP Leaks                                            │  │
│  │ • SSL Verification Disabled for .onion                   │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                 │
│  Layer 3: Data Protection                                      │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │ • Encrypted S3 Storage                                   │  │
│  │ • Hash-based Deduplication                               │  │
│  │ • Soft Deletes (Data Retention)                          │  │
│  │ • Environment Variables for Secrets                      │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                 │
│  Layer 4: Rate Limiting                                        │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │ • Configurable Request Limits                            │  │
│  │ • Queue-based Processing                                 │  │
│  │ • Retry Logic with Backoff                               │  │
│  └──────────────────────────────────────────────────────────┘  │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

## 🚀 Deployment Architecture (Production)

```
┌─────────────────────────────────────────────────────────────────┐
│                         PRODUCTION                              │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ┌──────────────┐                                              │
│  │   Nginx      │ (Reverse Proxy + SSL)                        │
│  └──────┬───────┘                                              │
│         │                                                       │
│         ▼                                                       │
│  ┌──────────────┐                                              │
│  │  PHP-FPM     │ (Laravel Application)                        │
│  └──────┬───────┘                                              │
│         │                                                       │
│         ├──────────┬──────────┬──────────┐                     │
│         ▼          ▼          ▼          ▼                     │
│  ┌──────────┐ ┌────────┐ ┌────────┐ ┌────────┐               │
│  │PostgreSQL│ │ Redis  │ │   S3   │ │  Tor   │               │
│  └──────────┘ └────────┘ └────────┘ └────────┘               │
│                                                                 │
│  ┌──────────────┐                                              │
│  │  Supervisor  │ (Process Manager)                            │
│  └──────┬───────┘                                              │
│         │                                                       │
│         ▼                                                       │
│  ┌──────────────┐                                              │
│  │   Horizon    │ (Queue Workers)                              │
│  └──────────────┘                                              │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

## 📁 File Organization

```
DarkExposure/
│
├── app/                          # Application code
│   ├── Http/
│   │   ├── Controllers/          # HTTP controllers
│   │   └── Middleware/           # Custom middleware
│   ├── Jobs/                     # Queue jobs
│   │   ├── ScrapeTargetJob.php   # Main scraping logic
│   │   └── SendLeakAlertJob.php  # Alert notifications
│   ├── Models/                   # Eloquent models
│   │   ├── Client.php
│   │   ├── Target.php
│   │   ├── Leak.php
│   │   ├── LeakSnapshot.php
│   │   ├── LeakAttachment.php
│   │   └── AlertLog.php
│   └── Providers/
│       └── AppServiceProvider.php # Tor HTTP macro
│
├── bootstrap/                    # Framework bootstrap
│   └── app.php                   # Laravel 11 config
│
├── config/                       # Configuration files
│   ├── horizon.php               # Queue configuration
│   └── services.php              # Tor proxy config
│
├── database/
│   ├── migrations/               # Database migrations
│   │   ├── *_create_clients_table.php
│   │   ├── *_create_targets_table.php
│   │   ├── *_create_leaks_table.php
│   │   ├── *_create_leak_snapshots_table.php
│   │   ├── *_create_leak_attachments_table.php
│   │   └── *_create_alert_logs_table.php
│   ├── factories/                # Model factories
│   └── seeders/                  # Database seeders
│
├── public/                       # Public web root
│   └── index.php                 # Entry point
│
├── resources/
│   ├── js/                       # Vue 3 + TypeScript
│   │   ├── app.ts                # Main entry
│   │   ├── Components/           # Vue components
│   │   └── Pages/                # Inertia pages
│   ├── css/                      # Stylesheets
│   │   └── app.css               # Tailwind CSS
│   └── views/                    # Blade templates
│
├── routes/
│   ├── web.php                   # Web routes
│   ├── api.php                   # API routes
│   └── console.php               # Artisan commands
│
├── storage/
│   ├── app/                      # Application storage
│   ├── framework/                # Framework files
│   └── logs/                     # Log files
│
├── .env.example                  # Environment template
├── composer.json                 # PHP dependencies
├── package.json                  # Node dependencies
├── tailwind.config.js            # Tailwind config
├── vite.config.ts                # Vite config
└── README.md                     # Documentation
```

## 🎯 Key Components

### 1. Tor HTTP Client
**Location**: `app/Providers/AppServiceProvider.php`
```php
Http::tor()->get($url)
```
- Routes all requests through Tor
- Realistic browser headers
- Configurable timeout
- SSL verification optional

### 2. Scraping Jobs
**Location**: `app/Jobs/ScrapeTargetJob.php`
- Long-running (5min timeout)
- Tor-based requests
- Deduplication via hash
- Automatic retry logic
- Snapshot capture
- Alert dispatching

### 3. Queue System
**Location**: `config/horizon.php`
- 3 separate queues
- Auto-scaling workers
- Job metrics
- Failed job tracking
- Web dashboard

### 4. Database Models
**Location**: `app/Models/`
- Full relationships
- Query scopes
- Type casting
- Soft deletes
- Helper methods

### 5. Admin Panel
**FilamentPHP v3**
- CRUD operations
- Dark theme
- Dashboard widgets
- Resource management
- User authentication

## 🔧 Configuration Points

### Environment Variables
- Database credentials
- Redis connection
- S3 storage
- Tor proxy settings
- Rate limiting
- Email configuration

### Queue Configuration
- Worker counts
- Timeout values
- Retry attempts
- Auto-scaling rules

### Storage Configuration
- S3 bucket
- Local storage
- File permissions
- Encryption

## 📈 Scalability

### Horizontal Scaling
- Multiple queue workers
- Load-balanced web servers
- Read replicas for PostgreSQL
- Redis cluster

### Vertical Scaling
- Increase worker memory
- Optimize database queries
- Cache frequently accessed data
- CDN for static assets

---

**Architecture Version**: 1.0
**Last Updated**: 2026-02-11
**Laravel Version**: 11.x
**FilamentPHP Version**: 3.2+
