# DarkExposure - Quick Start Guide

## For Users Without PHP/Composer Installed

Since you don't have PHP and Composer installed yet, follow these steps:

## Step 1: Install Prerequisites

### Option A: Laravel Herd (Recommended - Easiest)

1. Download **Laravel Herd** from https://herd.laravel.com/
2. Install it - this includes PHP, Composer, and Node.js
3. Herd will automatically detect Laravel projects in your designated folder
4. Skip to Step 2 below

### Option B: Manual Installation

#### 1. Install PHP 8.2+
- Download from: https://windows.php.net/download/
- Choose "VS16 x64 Thread Safe" version
- Extract to `C:\php`
- Add `C:\php` to system PATH:
  - Right-click "This PC" → Properties → Advanced System Settings
  - Environment Variables → System Variables → Path → Edit → New
  - Add: `C:\php`
- Copy `C:\php\php.ini-development` to `C:\php\php.ini`
- Edit `php.ini` and uncomment (remove `;` from):
  ```
  extension=pdo_pgsql
  extension=pgsql
  extension=curl
  extension=mbstring
  extension=openssl
  extension=fileinfo
  ```

#### 2. Install Composer
- Download from: https://getcomposer.org/download/
- Run the installer (it will auto-detect PHP)

#### 3. Install Node.js
- Download from: https://nodejs.org/
- Choose LTS version
- Run installer with default options

#### 4. Install PostgreSQL
- Download from: https://www.postgresql.org/download/windows/
- Run installer
- Remember the password you set for the `postgres` user
- Default port: 5432

#### 5. Install Redis (Memurai for Windows)
- Download from: https://www.memurai.com/get-memurai
- Install with default options
- It will run as a Windows service automatically

#### 6. Install Tor
- Download Tor Browser from: https://www.torproject.org/download/
- Or download standalone Tor Expert Bundle
- Tor runs on port 9050 by default

## Step 2: Run Setup Script

Once you have PHP and Composer installed:

```powershell
# Navigate to the DarkExposure folder
cd F:\Resume\ninor_project\Clone\DarkExposure

# Run the setup script
.\setup.ps1
```

This will:
- Check if all prerequisites are installed
- Install all PHP dependencies via Composer
- Install all Node.js dependencies via npm
- Create your `.env` file
- Generate application key

## Step 3: Configure Database

1. Create the database:
```powershell
# Open PostgreSQL command line (psql)
# Password is what you set during PostgreSQL installation
psql -U postgres

# In psql, run:
CREATE DATABASE darkexposure;
\q
```

2. Edit `.env` file and update database credentials:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=darkexposure
DB_USERNAME=postgres
DB_PASSWORD=your_postgres_password
```

## Step 4: Configure S3 Storage

You have several options:

### Option A: AWS S3 (Production)
1. Create an AWS account
2. Create an S3 bucket
3. Create IAM credentials with S3 access
4. Update `.env`:
```env
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your-bucket-name
AWS_ENDPOINT=https://s3.amazonaws.com
```

### Option B: MinIO (Local Development)
1. Download MinIO from: https://min.io/download
2. Run MinIO server:
```powershell
minio.exe server C:\minio-data
```
3. Access MinIO console at http://localhost:9000
4. Create a bucket called "darkexposure"
5. Update `.env`:
```env
AWS_ACCESS_KEY_ID=minioadmin
AWS_SECRET_ACCESS_KEY=minioadmin
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=darkexposure
AWS_ENDPOINT=http://localhost:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
```

### Option C: Local Storage (Quick Testing)
Update `.env`:
```env
FILESYSTEM_DISK=local
```

## Step 5: Run Migrations

```powershell
php artisan migrate
```

This creates all database tables.

## Step 6: Create Admin User

```powershell
php artisan make:filament-user
```

Enter your name, email, and password when prompted.

## Step 7: Start the Application

You need **3 terminal windows**:

### Terminal 1: Laravel Server
```powershell
php artisan serve
```

### Terminal 2: Horizon (Queue Worker)
```powershell
php artisan horizon
```

### Terminal 3: Vite Dev Server (Frontend)
```powershell
npm run dev
```

## Step 8: Access the Application

Open your browser:
- **Main App**: http://localhost:8000
- **Admin Panel**: http://localhost:8000/admin
- **Horizon Dashboard**: http://localhost:8000/horizon

Login with the admin credentials you created in Step 6.

## Verify Tor Connection

Test if Tor is working:

```powershell
# This should show your Tor IP (not your real IP)
curl --socks5-hostname 127.0.0.1:9050 https://check.torproject.org
```

## Troubleshooting

### "Class not found" errors
```powershell
composer dump-autoload
```

### "npm command not found"
Install Node.js from https://nodejs.org/

### "Connection refused" to PostgreSQL
- Check if PostgreSQL service is running in Services (services.msc)
- Verify credentials in `.env`

### "Connection refused" to Redis
- Check if Memurai service is running in Services
- Or start Redis manually

### Tor not working
- Make sure Tor Browser is running, or
- Start standalone Tor service
- Verify port 9050 is open

### Port 8000 already in use
```powershell
# Use a different port
php artisan serve --port=8001
```

## Next Steps

1. **Create a Client** in the admin panel
2. **Add Targets** to monitor (domains, emails, keywords)
3. **Dispatch a scraping job** to test:
```php
use App\Models\Target;
use App\Jobs\ScrapeTargetJob;

$target = Target::first();
dispatch(new ScrapeTargetJob($target));
```
4. **Monitor jobs** in Horizon: http://localhost:8000/horizon

## Production Deployment

For production deployment, see the main README.md file for:
- Optimization commands
- Web server configuration (Nginx/Apache)
- Supervisor setup for Horizon
- SSL certificate setup
- Security hardening

## Support

If you encounter issues:
1. Check the logs in `storage/logs/laravel.log`
2. Check Horizon failed jobs dashboard
3. Verify all services are running (PostgreSQL, Redis, Tor)
4. Ensure all environment variables are set correctly

## Security Warning

⚠️ **This platform is for legitimate security research only.**

- Ensure compliance with all applicable laws
- Use responsibly and ethically
- Never use for illegal activities
- Secure your admin panel with strong passwords
- Use HTTPS in production
- Regularly update dependencies
