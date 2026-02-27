# DarkExposure Installation Checklist

Use this checklist to track your installation progress.

## Phase 1: Prerequisites Installation

### Required Software
- [ ] **PHP 8.2+** installed and in PATH
  - Test: `php --version`
  - Download: https://windows.php.net/download/
  
- [ ] **Composer** installed
  - Test: `composer --version`
  - Download: https://getcomposer.org/download/
  
- [ ] **Node.js 18+** and npm installed
  - Test: `node --version` and `npm --version`
  - Download: https://nodejs.org/
  
- [ ] **PostgreSQL 14+** installed and running
  - Test: `psql --version`
  - Download: https://www.postgresql.org/download/windows/
  
- [ ] **Redis** (Memurai for Windows) installed and running
  - Test: Check Services (services.msc) for Memurai
  - Download: https://www.memurai.com/get-memurai
  
- [ ] **Tor** installed and running on port 9050
  - Test: `curl --socks5-hostname 127.0.0.1:9050 https://check.torproject.org`
  - Download: https://www.torproject.org/download/

### Optional (for S3 storage)
- [ ] **AWS Account** with S3 bucket created, OR
- [ ] **MinIO** installed for local S3-compatible storage
  - Download: https://min.io/download

---

## Phase 2: Project Setup

### Initial Setup
- [ ] Navigate to project directory
  ```powershell
  cd F:\Resume\ninor_project\Clone\DarkExposure
  ```

- [ ] Run setup script
  ```powershell
  .\setup.ps1
  ```
  This will:
  - [ ] Install Composer dependencies
  - [ ] Install NPM dependencies
  - [ ] Create .env file
  - [ ] Generate application key

### Database Configuration
- [ ] Create PostgreSQL database
  ```powershell
  psql -U postgres
  CREATE DATABASE darkexposure;
  \q
  ```

- [ ] Update `.env` with database credentials
  ```env
  DB_CONNECTION=pgsql
  DB_HOST=127.0.0.1
  DB_PORT=5432
  DB_DATABASE=darkexposure
  DB_USERNAME=postgres
  DB_PASSWORD=your_password_here
  ```

### Storage Configuration
Choose one option:

#### Option A: Local Storage (Quick Testing)
- [ ] Update `.env`
  ```env
  FILESYSTEM_DISK=local
  ```

#### Option B: AWS S3 (Production)
- [ ] Create S3 bucket
- [ ] Create IAM credentials
- [ ] Update `.env`
  ```env
  AWS_ACCESS_KEY_ID=your_key
  AWS_SECRET_ACCESS_KEY=your_secret
  AWS_DEFAULT_REGION=us-east-1
  AWS_BUCKET=your-bucket-name
  ```

#### Option C: MinIO (Local S3)
- [ ] Start MinIO server
- [ ] Create bucket "darkexposure"
- [ ] Update `.env`
  ```env
  AWS_ACCESS_KEY_ID=minioadmin
  AWS_SECRET_ACCESS_KEY=minioadmin
  AWS_ENDPOINT=http://localhost:9000
  AWS_BUCKET=darkexposure
  AWS_USE_PATH_STYLE_ENDPOINT=true
  ```

---

## Phase 3: Laravel Installation

### Install Additional Packages
- [ ] Install FilamentPHP
  ```powershell
  composer require filament/filament:"^3.2" --optimize-autoloader
  php artisan filament:install --panels
  ```

- [ ] Install Laravel Breeze
  ```powershell
  composer require laravel/breeze
  php artisan breeze:install vue --typescript --dark
  ```

- [ ] Install Horizon
  ```powershell
  composer require laravel/horizon
  php artisan horizon:install
  ```

### Database Migration
- [ ] Run migrations
  ```powershell
  php artisan migrate
  ```
  Expected tables:
  - [ ] users
  - [ ] clients
  - [ ] targets
  - [ ] leaks
  - [ ] leak_snapshots
  - [ ] leak_attachments
  - [ ] alert_logs
  - [ ] jobs (Horizon)
  - [ ] failed_jobs

### Create Admin User
- [ ] Create Filament admin user
  ```powershell
  php artisan make:filament-user
  ```
  - Name: _______________
  - Email: _______________
  - Password: _______________

---

## Phase 4: Build & Start

### Build Frontend Assets
- [ ] Build assets
  ```powershell
  npm run build
  ```
  OR for development:
  ```powershell
  npm run dev
  ```

### Start Services
Open 3 terminal windows:

#### Terminal 1: Laravel Server
- [ ] Start Laravel
  ```powershell
  php artisan serve
  ```
  - Running on: http://localhost:8000

#### Terminal 2: Horizon Queue Worker
- [ ] Start Horizon
  ```powershell
  php artisan horizon
  ```
  - Dashboard: http://localhost:8000/horizon

#### Terminal 3: Vite Dev Server (Development Only)
- [ ] Start Vite
  ```powershell
  npm run dev
  ```

---

## Phase 5: Verification

### Test Access
- [ ] Main application accessible at http://localhost:8000
- [ ] Can login with admin credentials
- [ ] Admin panel accessible at http://localhost:8000/admin
- [ ] Horizon dashboard accessible at http://localhost:8000/horizon

### Test Tor Connection
- [ ] Tor is running
  ```powershell
  curl --socks5-hostname 127.0.0.1:9050 https://check.torproject.org
  ```
- [ ] Should show Tor IP (not your real IP)

### Test Database
- [ ] Can create a client in admin panel
- [ ] Can create a target in admin panel
- [ ] Data persists after refresh

### Test Queue System
- [ ] Horizon shows active supervisors
- [ ] Can dispatch a test job
  ```php
  use App\Models\Target;
  use App\Jobs\ScrapeTargetJob;
  
  $target = Target::first();
  dispatch(new ScrapeTargetJob($target));
  ```
- [ ] Job appears in Horizon dashboard
- [ ] Job processes successfully

### Test Storage
- [ ] Can upload files (if using S3)
- [ ] Files are accessible
- [ ] Screenshots can be stored

---

## Phase 6: Configuration & Optimization

### Security
- [ ] Change default admin password to strong password
- [ ] Review `.env` for sensitive data
- [ ] Ensure `.env` is in `.gitignore`
- [ ] Configure rate limiting if needed

### Performance
- [ ] Run optimization commands (production only)
  ```powershell
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

### Monitoring
- [ ] Set up log rotation
- [ ] Configure error reporting
- [ ] Set up backup strategy for database
- [ ] Configure S3 bucket lifecycle policies

---

## Phase 7: First Use

### Create Your First Monitoring Target
- [ ] Login to admin panel
- [ ] Create a client
  - Name: _______________
  - Email: _______________
  - Priority: _______________

- [ ] Create a target for the client
  - Type: [ ] Domain [ ] Email [ ] Keyword [ ] IP [ ] Username
  - Value: _______________
  - Keywords: _______________
  - Check Frequency: _____ hours

### Test Scraping
- [ ] Dispatch scraping job manually
- [ ] Monitor job in Horizon
- [ ] Check logs for any errors
- [ ] Verify results in database

### Test Alerts
- [ ] Configure email settings in `.env`
- [ ] Test alert notification
- [ ] Verify alert log created

---

---
1: 
2: ## Phase 8: Python Screenshot Service
3: 
4: ### Environment Setup
5: - [ ] **Python 3.10+** installed
6: - [ ] **Google Chrome** or **Chromium** installed (for headless browser)
7: - [ ] **Tesseract OCR** installed
8:   - Download: https://github.com/UB-Mannheim/tesseract/wiki
9: - [ ] Create virtual environment
10:   ```powershell
11:   python -m venv .venv
12:   .\.venv\Scripts\activate
13:   pip install -r requirements.txt
14:   ```
15: 
16: ### Verification
17: - [ ] Start Python service
18:   ```powershell
19:   php artisan screenshot:server
20:   ```
21: - [ ] Test API endpoint
22:   ```powershell
23:   curl "http://127.0.0.1:5000/capture?url=http://example.onion"
24:   ```
25: 
26: ---
27: 
28: ## Troubleshooting Checklist

If something doesn't work, check:

### General
- [ ] All services are running (PostgreSQL, Redis, Tor)
- [ ] `.env` file exists and is configured correctly
- [ ] Composer dependencies installed (`vendor/` folder exists)
- [ ] NPM dependencies installed (`node_modules/` folder exists)
- [ ] Application key is generated (`APP_KEY` in `.env`)

### Database Issues
- [ ] PostgreSQL service is running
- [ ] Database `darkexposure` exists
- [ ] Credentials in `.env` are correct
- [ ] Migrations have been run
- [ ] Check `storage/logs/laravel.log` for errors

### Queue Issues
- [ ] Redis service is running
- [ ] Horizon is running (`php artisan horizon`)
- [ ] Check Horizon dashboard for failed jobs
- [ ] Check queue configuration in `config/horizon.php`

### Tor Issues
- [ ] Tor is running on port 9050
- [ ] Test connection: `curl --socks5-hostname 127.0.0.1:9050 https://check.torproject.org`
- [ ] Check `TOR_ENABLED=true` in `.env`
- [ ] Verify proxy settings in `config/services.php`

### Frontend Issues
- [ ] Vite dev server is running (development)
- [ ] Assets are built (`npm run build` for production)
- [ ] Check browser console for errors
- [ ] Clear browser cache

---

## Production Deployment Checklist

When deploying to production:

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Use strong `APP_KEY`
- [ ] Configure proper database credentials
- [ ] Set up SSL certificate (HTTPS)
- [ ] Configure web server (Nginx/Apache)
- [ ] Set up Supervisor for Horizon
- [ ] Configure firewall rules
- [ ] Set up automated backups
- [ ] Configure log rotation
- [ ] Set up monitoring/alerting
- [ ] Run optimization commands
- [ ] Test all functionality
- [ ] Set up CI/CD pipeline (optional)

---

## Notes & Issues

Use this space to track any issues or notes during installation:

```
Date: _______________
Issue: _______________________________________________
Solution: _______________________________________________

Date: _______________
Issue: _______________________________________________
Solution: _______________________________________________

Date: _______________
Issue: _______________________________________________
Solution: _______________________________________________
```

---

## Installation Complete! 🎉

Once all checkboxes are checked, your DarkExposure installation is complete and ready to use.

**Next Steps:**
1. Read the full documentation in README.md
2. Explore the admin panel
3. Create monitoring targets
4. Customize scrapers for your needs
5. Set up automated scheduling
6. Configure alerting channels

**Support:**
- Check logs: `storage/logs/laravel.log`
- Review Horizon dashboard for queue issues
- Consult README.md and QUICKSTART.md
- Check Laravel documentation: https://laravel.com/docs/11.x

---

**Installation Date**: _______________
**Installed By**: _______________
**Version**: Laravel 11 + FilamentPHP 3.2
