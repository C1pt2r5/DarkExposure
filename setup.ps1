# DarkExposure Setup Script
# Run this after installing PHP and Composer

Write-Host "==================================" -ForegroundColor Cyan
Write-Host "DarkExposure Setup Script" -ForegroundColor Cyan
Write-Host "==================================" -ForegroundColor Cyan
Write-Host ""

# Check prerequisites
Write-Host "Checking prerequisites..." -ForegroundColor Yellow

# Check PHP
try {
    $phpVersion = php -v 2>$null
    if ($phpVersion -match "PHP (\d+\.\d+)") {
        Write-Host "[OK] PHP $($matches[1]) found" -ForegroundColor Green
    }
    else {
        Write-Host "[ERROR] PHP not found properly. Please install PHP 8.2 or higher" -ForegroundColor Red
        exit 1
    }
}
catch {
    Write-Host "[ERROR] PHP not found. Please install PHP 8.2 or higher" -ForegroundColor Red
    exit 1
}

# Check Composer
try {
    $composerVersion = composer --version 2>$null
    if ($composerVersion) {
        Write-Host "[OK] Composer found" -ForegroundColor Green
    }
    else {
        Write-Host "[ERROR] Composer not found. Please install Composer" -ForegroundColor Red
        exit 1
    }
}
catch {
    Write-Host "[ERROR] Composer not found. Please install Composer" -ForegroundColor Red
    exit 1
}

# Check Node.js
try {
    $nodeVersion = node --version 2>$null
    if ($nodeVersion) {
        Write-Host "[OK] Node.js $nodeVersion found" -ForegroundColor Green
    }
    else {
        Write-Host "[WARN] Node.js not found. You will need it for frontend assets" -ForegroundColor Yellow
    }
}
catch {
    Write-Host "[WARN] Node.js not found. You will need it for frontend assets" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Installing dependencies..." -ForegroundColor Yellow
Write-Host ""

# Install Composer dependencies
Write-Host "Installing PHP dependencies..." -ForegroundColor Cyan
composer install --optimize-autoloader
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Composer install failed" -ForegroundColor Red
    exit 1
}
Write-Host "[OK] PHP dependencies installed" -ForegroundColor Green

# Install NPM dependencies
if (Get-Command node -ErrorAction SilentlyContinue) {
    Write-Host ""
    Write-Host "Installing Node dependencies..." -ForegroundColor Cyan
    npm install
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[ERROR] NPM install failed" -ForegroundColor Red
        exit 1
    }
    Write-Host "[OK] Node dependencies installed" -ForegroundColor Green
}

# Copy .env file
Write-Host ""
if (-not (Test-Path ".env")) {
    Write-Host "Creating .env file..." -ForegroundColor Cyan
    Copy-Item ".env.example" ".env"
    Write-Host "[OK] .env file created" -ForegroundColor Green
}
else {
    Write-Host "[WARN] .env file already exists, skipping" -ForegroundColor Yellow
}

# Generate application key
Write-Host ""
Write-Host "Generating application key..." -ForegroundColor Cyan
php artisan key:generate --ansi
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Key generation failed. Did you run composer install?" -ForegroundColor Red
}
else {
    Write-Host "[OK] Application key generated" -ForegroundColor Green
}

Write-Host ""
Write-Host "==================================" -ForegroundColor Cyan
Write-Host "Setup Complete!" -ForegroundColor Green
Write-Host "==================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Yellow
Write-Host "1. Install and start PostgreSQL" -ForegroundColor White
Write-Host "2. Install and start Redis (or Memurai for Windows)" -ForegroundColor White
Write-Host "3. Install and start Tor" -ForegroundColor White
Write-Host "4. Configure .env file with your database and S3 credentials" -ForegroundColor White
Write-Host "5. Run: php artisan migrate" -ForegroundColor White
Write-Host "6. Run: php artisan make:filament-user" -ForegroundColor White
Write-Host "7. Run: php artisan serve" -ForegroundColor White
Write-Host "8. Run: php artisan horizon" -ForegroundColor White
Write-Host "9. Run: npm run dev" -ForegroundColor White
Write-Host ""
Write-Host "Access the application at: http://localhost:8000" -ForegroundColor Cyan
Write-Host "Access the admin panel at: http://localhost:8000/admin" -ForegroundColor Cyan
Write-Host "Access Horizon at: http://localhost:8000/horizon" -ForegroundColor Cyan
Write-Host ""
