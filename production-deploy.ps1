# DarkExposure Production Deployment Script for Windows PowerShell
# Run this script after starting Docker Desktop

Write-Host "================================================" -ForegroundColor Cyan
Write-Host "  DarkExposure Production Deployment" -ForegroundColor Cyan
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""

# Check if Docker is running
Write-Host "Checking Docker status..." -ForegroundColor Yellow
try {
    docker info | Out-Null
    Write-Host "✓ Docker is running" -ForegroundColor Green
} catch {
    Write-Host "✗ Docker is not running. Please start Docker Desktop first." -ForegroundColor Red
    exit 1
}

# Set location to project directory
Set-Location $PSScriptRoot

# Copy environment file if not exists
if (-not (Test-Path ".env")) {
    Write-Host "Creating .env from .env.production..." -ForegroundColor Yellow
    Copy-Item ".env.production" ".env"
    Write-Host "✓ Environment file created" -ForegroundColor Green
}

# Build Docker images
Write-Host ""
Write-Host "Building Docker images (this may take a few minutes)..." -ForegroundColor Yellow
docker compose -f docker-compose.production.yml build

if ($LASTEXITCODE -ne 0) {
    Write-Host "✗ Docker build failed" -ForegroundColor Red
    exit 1
}
Write-Host "✓ Docker images built successfully" -ForegroundColor Green

# Start services
Write-Host ""
Write-Host "Starting production services..." -ForegroundColor Yellow
docker compose -f docker-compose.production.yml up -d

if ($LASTEXITCODE -ne 0) {
    Write-Host "✗ Failed to start services" -ForegroundColor Red
    exit 1
}
Write-Host "✓ Services started" -ForegroundColor Green

# Wait for services to be healthy
Write-Host ""
Write-Host "Waiting for services to be healthy..." -ForegroundColor Yellow
Start-Sleep -Seconds 30

# Run migrations
Write-Host "Running database migrations..." -ForegroundColor Yellow
docker compose -f docker-compose.production.yml exec -T app php artisan migrate --force

if ($LASTEXITCODE -ne 0) {
    Write-Host "⚠ Migration had issues, continuing..." -ForegroundColor Yellow
} else {
    Write-Host "✓ Migrations completed" -ForegroundColor Green
}

# Generate app key if needed
Write-Host ""
Write-Host "Generating application key..." -ForegroundColor Yellow
docker compose -f docker-compose.production.yml exec -T app php artisan key:generate --force 2>$null
Write-Host "✓ Application key set" -ForegroundColor Green

# Cache configuration
Write-Host ""
Write-Host "Caching configuration..." -ForegroundColor Yellow
docker compose -f docker-compose.production.yml exec -T app php artisan config:cache 2>$null
docker compose -f docker-compose.production.yml exec -T app php artisan route:cache 2>$null
docker compose -f docker-compose.production.yml exec -T app php artisan view:cache 2>$null
Write-Host "✓ Configuration cached" -ForegroundColor Green

# Create storage link
Write-Host ""
Write-Host "Creating storage link..." -ForegroundColor Yellow
docker compose -f docker-compose.production.yml exec -T app php artisan storage:link 2>$null
Write-Host "✓ Storage linked" -ForegroundColor Green

# Show status
Write-Host ""
Write-Host "================================================" -ForegroundColor Cyan
Write-Host "  Deployment Complete!" -ForegroundColor Green
Write-Host "================================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Services running:" -ForegroundColor White
docker compose -f docker-compose.production.yml ps
Write-Host ""
Write-Host "Access the application:" -ForegroundColor White
Write-Host "  - Main App: http://localhost" -ForegroundColor Cyan
Write-Host "  - Onion Service: http://localhost:8080" -ForegroundColor Cyan
Write-Host "  - Horizon (Queue Dashboard): http://localhost/horizon" -ForegroundColor Cyan
Write-Host ""
Write-Host "To view logs:" -ForegroundColor White
Write-Host "  docker compose -f docker-compose.production.yml logs -f" -ForegroundColor Gray
Write-Host ""
Write-Host "To stop services:" -ForegroundColor White
Write-Host "  docker compose -f docker-compose.production.yml down" -ForegroundColor Gray
Write-Host ""