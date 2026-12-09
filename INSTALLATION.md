# Installation Guide — Logistics & Transport Management ERP

## 1. System Requirements

- **PHP:** 8.2+ (tested on PHP 8.2.12)
  - Required extensions: `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (tested on MariaDB 10.4.32)
- **Composer:** 2.x
- **Node.js & NPM:** Node 20+ / NPM 10+
- **Web Server:** Apache (XAMPP / virtual host pointing to `public/`) or Nginx + PHP-FPM, or `php artisan serve` for local development.

---

## 2. Local Setup Steps

```bash
# 1. Clone or navigate into the project directory
cd c:\xampp\htdocs\logisitc_billing

# 2. Install PHP dependencies
composer install

# 3. Install frontend dependencies & build Vite assets (Bootstrap 5, Icons, Chart.js)
npm install
npm run build

# 4. Configure environment
cp .env.example .env
php artisan key:generate
```

Update `.env` with your MySQL credentials:

```env
APP_NAME="Logistics & Transport ERP"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=logistic_billing
DB_USERNAME=root
DB_PASSWORD=
```

Create the database, run migrations, seed demo data, and link storage:

```bash
# 5. Create MySQL database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS logistic_billing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 6. Run migrations and demo seeders
php artisan migrate --seed

# 7. Create public storage symlink for uploaded logos, documents, PODs & attachments
php artisan storage:link

# 8. Start the development server
php artisan serve
```

---

## 3. Development Demo Credentials

All seeded demo accounts use the development password `Admin@12345` (configurable via `DEV_ADMIN_PASSWORD` in `.env` prior to seeding; **never use demo passwords in production**):

| Role | Email | Capabilities |
|---|---|---|
| Super Admin | `superadmin@logisticserp.local` | Full unrestricted access |
| Admin | `admin@logisticserp.local` | Users, settings, masters, operations, finance, reports |
| Manager | `manager@logisticserp.local` | Operations, rate overrides, cancellations, P&L, reports |
| Booking Staff | `booking@logisticserp.local` | Create/view bookings, view rates, print receipts |
| Dispatch Staff | `dispatch@logisticserp.local` | Create dispatches, assign vehicles, record deliveries/POD |
| Accounts Staff | `accounts@logisticserp.local` | Vendor collections, transporter payments, expenses, ledgers, reports |
| Viewer | `viewer@logisticserp.local` | Read-only dashboard, operations & reports |

---

## 4. Running Automated Tests

```bash
php artisan test
```
