# Deployment Guide - Medicine Inventory System

## Quick Start Guide

This guide will help you get the Medicine Inventory System up and running on your local development environment or production server.

---

## Prerequisites

Before starting, ensure you have:

- ✅ PHP 8.2 or higher
- ✅ Composer (latest version)
- ✅ Node.js 18+ and npm
- ✅ MySQL 8.0+ or PostgreSQL 13+
- ✅ Apache or Nginx web server
- ✅ Git (optional, for version control)

---

## Step-by-Step Installation

### Step 1: Database Setup

**MySQL:**
```sql
CREATE DATABASE medsinv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'medsinv_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON medsinv.* TO 'medsinv_user'@'localhost';
FLUSH PRIVILEGES;
```

**PostgreSQL:**
```sql
CREATE DATABASE medsinv;
CREATE USER medsinv_user WITH PASSWORD 'your_secure_password';
GRANT ALL PRIVILEGES ON DATABASE medsinv TO medsinv_user;
```

---

### Step 2: Laravel Backend Setup

```bash
# Navigate to project directory
cd c:\xampp\htdocs\medsinv

# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

**Configure `.env` file:**
```env
APP_NAME="Medicine Inventory System"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medsinv
DB_USERNAME=medsinv_user
DB_PASSWORD=your_secure_password

SANCTUM_STATEFUL_DOMAINS=localhost:3000
SESSION_DOMAIN=localhost
```

**Run migrations and seed:**
```bash
# Create database tables
php artisan migrate

# Seed with sample data (optional)
php artisan db:seed

# Start Laravel development server
php artisan serve
```

Laravel backend will now be running at: **http://localhost:8000**

---

### Step 3: React SPA Setup (Warehouse UI)

```bash
# Navigate to React app folder
cd warehouse-spa

# Install JavaScript dependencies
npm install

# Copy environment file
cp .env.example .env
```

**Configure `warehouse-spa/.env` file:**
```env
VITE_API_URL=http://localhost:8000/api
```

**Start development server:**
```bash
npm run dev
```

React SPA will now be running at: **http://localhost:3000**

---

### Step 4: Register Middleware (Important!)

Edit `bootstrap/app.php` and register the CheckRole middleware:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

---

## Testing the Installation

### 1. Test Laravel Backend
Open browser: `http://localhost:8000`
- You should see Laravel welcome page or redirect to login

### 2. Test Manager Portal
Open browser: `http://localhost:8000/manager/login`
- Login with: **manager@example.com** / **password**
- You should see the dashboard

### 3. Test Warehouse SPA
Open browser: `http://localhost:3000`
- Login with: **warehouse@example.com** / **password**
- You should see the inventory interface

### 4. Test API Endpoints
Using Postman or curl:

```bash
# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"warehouse@example.com","password":"password"}'

# Get items (use token from login response)
curl -X GET http://localhost:8000/api/items \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

---

## Production Deployment

### Laravel Backend (Production)

**1. Update Environment**
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Use production database credentials
DB_CONNECTION=mysql
DB_HOST=your-db-host
DB_DATABASE=your-db-name
DB_USERNAME=your-db-user
DB_PASSWORD=your-secure-password

SANCTUM_STATEFUL_DOMAINS=yourdomain.com
SESSION_DOMAIN=yourdomain.com
```

**2. Optimize Laravel**
```bash
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**3. Set Permissions**
```bash
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

**4. Apache Configuration**
```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    DocumentRoot /var/www/medsinv/public

    <Directory /var/www/medsinv/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/medsinv-error.log
    CustomLog ${APACHE_LOG_DIR}/medsinv-access.log combined
</VirtualHost>
```

---

### React SPA (Production)

**1. Update Environment**
```env
VITE_API_URL=https://yourdomain.com/api
```

**2. Build Production Bundle**
```bash
cd warehouse-spa
npm run build
```

**3. Deploy**
Upload the `dist/` folder to your web server and configure:

**Nginx Configuration:**
```nginx
server {
    listen 80;
    server_name warehouse.yourdomain.com;
    root /var/www/warehouse-spa/dist;
    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }
}
```

---

## Troubleshooting

### Issue: 500 Internal Server Error
**Solution:**
```bash
php artisan cache:clear
php artisan config:clear
chmod -R 755 storage bootstrap/cache
```

### Issue: CORS Error in React SPA
**Solution:** Update `config/cors.php`:
```php
'paths' => ['api/*'],
'allowed_origins' => ['http://localhost:3000', 'https://yourdomain.com'],
'supports_credentials' => true,
```

### Issue: Blade Views Not Found
**Solution:**
```bash
php artisan view:clear
composer dump-autoload
```

### Issue: Database Connection Failed
**Solution:**
- Verify MySQL/PostgreSQL is running
- Check database credentials in `.env`
- Test connection: `php artisan migrate:status`

---

## Post-Installation Steps

1. **Change Default Passwords**
   - Login to Manager portal
   - Navigate to user management
   - Update all default passwords

2. **Configure Email (Optional)**
   - Update mail settings in `.env`
   - Test email functionality

3. **Setup Backup**
   - Implement database backup strategy
   - Schedule regular backups with cron

4. **Enable HTTPS**
   - Install SSL certificate
   - Update APP_URL and VITE_API_URL
   - Force HTTPS in production

5. **Monitor Logs**
   - Laravel logs: `storage/logs/laravel.log`
   - Web server logs: `/var/log/apache2/` or `/var/log/nginx/`

---

## System Requirements

### Minimum Requirements
- **CPU**: 2 cores
- **RAM**: 2GB
- **Storage**: 10GB
- **Network**: 10 Mbps

### Recommended Requirements
- **CPU**: 4 cores
- **RAM**: 4GB
- **Storage**: 20GB SSD
- **Network**: 100 Mbps

---

## Support

For technical support:
- 📧 Email: support@example.com
- 📚 Documentation: See README.md
- 🐛 Issues: Report bugs to IT department

---

## Maintenance

### Daily Tasks
- Monitor system performance
- Check error logs
- Verify backup completion

### Weekly Tasks
- Review inventory data accuracy
- Update item masterlist if needed
- Generate weekly reports

### Monthly Tasks
- Database optimization
- Security updates
- User access review

---

## Security Best Practices

1. ✅ Use strong passwords
2. ✅ Enable HTTPS in production
3. ✅ Keep Laravel and dependencies updated
4. ✅ Regular security audits
5. ✅ Implement rate limiting
6. ✅ Regular database backups
7. ✅ Monitor access logs
8. ✅ Use environment variables for secrets

---

## Next Steps

After successful installation:
1. Review [README.md](./README.md) for full documentation
2. Check [API_CONTRACT.md](./API_CONTRACT.md) for API details
3. See [PROJECT_STRUCTURE.md](./PROJECT_STRUCTURE.md) for codebase overview
4. Train users on system usage
5. Customize as per your organization's needs
