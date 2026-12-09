# Production Deployment Guide — Logistics & Transport Management ERP

## 1. Pre-Deployment Checklist

- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
- Never commit `.env`, `storage/`, or database dumps to Git.
- Generate a fresh `APP_KEY` on the production server (`php artisan key:generate`).
- Configure a dedicated MySQL 8+ user with least-privilege permissions on the production database (`SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES`).
- Remove or change all seeded development passwords immediately in production, and run only `RbacAndSettingsSeeder` (not `DemoOperationsSeeder`) on a clean production install.

---

## 2. Server Build & Optimization Commands

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan storage:link

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ensure the web server user (`www-data` or `nginx`) owns `storage/` and `bootstrap/cache/` (`chmod -R 775 storage bootstrap/cache`).

---

## 3. Web Server Configuration (Nginx Example)

Point the document root to `public/`:

```nginx
server {
    listen 443 ssl http2;
    server_name erp.yourcompany.com;
    root /var/www/logistic_erp/public;
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 4. Database & File Backups

Schedule daily automated MySQL backups and `storage/app/public` backups via cron:

```bash
# Daily MySQL dump at 02:00 AM
0 2 * * * mysqldump -u erp_backup -p'STRONG_PASS' --single-transaction --routines logistic_billing | gzip > /backups/erp_db_$(date +\%F).sql.gz

# Daily uploaded PODs, logos & attachments backup
30 2 * * * tar -czf /backups/erp_storage_$(date +\%F).tar.gz /var/www/logistic_erp/storage/app/public
```
