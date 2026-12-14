# Production Deployment Guide (Linux VPS — Apache / Nginx)

## 1. Environment Variables (`backend/.env`)
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://api.yourdomain.com`
- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`
- `DB_DATABASE=inventory_saas`
- `DB_USERNAME=inventory_user`
- `DB_PASSWORD=<strong-password>`
- `SANCTUM_STATEFUL_DOMAINS=app.yourdomain.com`

## 2. Backend Setup
```bash
cd backend
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=PlanSeeder --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RoleSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. Frontend Build (`frontend/`)
```bash
cd frontend
npm ci
npm run build
```
Serve `frontend/dist` via Nginx or Apache.

## 4. Nginx Configuration Example
```nginx
server {
    listen 80;
    server_name api.yourdomain.com;
    root /var/www/inventory-saas/backend/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## 5. Database Backup & Restore
```bash
# Backup
mysqldump -u inventory_user -p --single-transaction inventory_saas > backup_$(date +%F).sql

# Restore
mysql -u inventory_user -p inventory_saas < backup_YYYY-MM-DD.sql
```
