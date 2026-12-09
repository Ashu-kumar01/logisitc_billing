# Logistics & Transport Management ERP

A complete, production-ready Logistics, Product Booking & Transport Management ERP software built with PHP 8.2+, Laravel, MySQL/MariaDB, Bootstrap 5, Blade, and Chart.js.

> **Work Log Notice:** This `README.md` was created first and records the original Master Project Prompt along with all architecture, modules, database tables, business rules, tests, and implementation work completed in this repository.

---

## Table of Contents

1. [Original Master Project Prompt](#original-master-project-prompt)
2. [Implementation Progress & Work Summary](#implementation-progress--work-summary)
3. [Project Documentation Index](#project-documentation-index)
4. [Quick Start & Installation](#quick-start--installation)

---

## Original Master Project Prompt

```text
MASTER PROJECT PROMPT

Build a Complete Logistics, Product Booking & Transport Management ERP Software

1. YOUR ROLE

Act as a Senior Software Architect, Laravel Developer, MySQL Database Architect, UI/UX Designer, QA Engineer, Security Engineer, and DevOps Engineer.

Your responsibility is to design, develop, test, debug, and deliver a complete, professional, production-ready Logistics & Transport Management ERP Software.

Do not create only a UI prototype or static dashboard.

Build a fully functional software with working frontend, backend, database, business logic, authentication, authorization, billing, PDF generation, reports, and automated tests.

Work directly in the existing project directory if one exists. Inspect the existing project before making changes. Do not overwrite existing working code unnecessarily.

Do not stop after creating the architecture or development plan. Continue implementation until the complete project is functional and tested.

---

2. PROJECT OVERVIEW

Project Name: Logistics & Transport Management ERP

Business Type: Product Booking, Transportation Service, Freight Management, and Logistics Profit Management.

The company receives products from vendors who want their products transported from one city to another.

The company collects transportation charges from vendors and arranges transportation through external transporters.

The company earns profit from the difference between:

1. Amount collected from the vendor.
2. Actual amount paid to the transporter.
3. Additional operational expenses.

IMPORTANT BUSINESS MODEL:

The company does NOT necessarily purchase the vendor's products.

The vendor owns the products. The company provides transportation services.

Example:

Vendor brings 4 pieces of Product A.

Vendor transport rate: ₹40 per piece.

Vendor collection: 4 × ₹40 = ₹160.

Actual transporter cost: ₹100.

Company gross profit: ₹160 - ₹100 = ₹60.

The software must maintain vendor collections, transporter expenses, and company profit separately.

---

3. TECHNOLOGY STACK

Use the following technologies:

Backend:
- PHP 8.2+ compatible code.
- Laravel 12 or the latest compatible stable Laravel version.
- Laravel Eloquent ORM.
- Laravel Authentication.
- Laravel Form Requests.
- Laravel Policies and Gates.
- RESTful architecture where appropriate.

Database:
- MySQL 8+.
- Proper foreign keys.
- Database indexes.
- Transactions.
- Referential integrity.
- Normalized relational schema.

Frontend:
- HTML5.
- CSS3.
- Bootstrap 5.
- JavaScript.
- AJAX / Fetch API where appropriate.
- Blade Templates.
- Chart.js.

Other:
- Composer.
- NPM/Vite.
- Git.
- PDF generation using an appropriate Laravel-compatible library.
- Excel export using Laravel Excel or an appropriate compatible library.

Prefer Laravel Blade and Bootstrap for the first version. Do not unnecessarily introduce React or another frontend framework.

---

4. USER INTERFACE & DESIGN

Build a modern, premium, professional ERP dashboard.

Design requirements:
- Responsive desktop, tablet, and mobile layouts.
- Professional sidebar navigation.
- Top navigation bar.
- Breadcrumb navigation.
- Dashboard cards.
- Data tables with search, filters, pagination, and sorting.
- Clean forms with validation.
- Confirmation dialogs.
- Toast notifications.
- Loading indicators.
- Empty states.
- Error states.
- Consistent typography and spacing.
- Professional light theme.
- Consistent color system.
- Accessible form labels and controls.

Use a clean logistics/enterprise design language.
Avoid an outdated generic admin template.
Every page must be visually consistent.

---

5. CORE MODULES

Develop all the following modules:
A. Authentication & User Management (Super Admin, Admin, Manager, Booking Staff, Dispatch Staff, Accounts Staff, Viewer)
B. Dashboard (KPIs, Charts, Recent Activity)
C. Vendor Management (CRUD, Ledger, Booking/Payment History, Documents)
D. Product Management (Categories, Units, HSN, Multi-product bookings)
E. City & Location Management (States, Cities, Locations, Pickup/Delivery/Warehouse/Both)
F. Transporter Management (CRUD, Ledger, Payment History)
G. Transporter Vehicle Management (Vehicles, Drivers, Capacities)
H. Vendor Rate Master (Route/Vendor specific, Quantity & Fixed/Trip rates, Minimum Charges, Effective Dates)
I. Transporter Rate Master (Quantity & Fixed/Trip rates, Override with reason)
J. Product Booking / Receiving Management (Multi-product, Multi-destination, Rate snapshots, Partial dispatch)
K. Automatic Rate Calculation Engine (Decimal accuracy, Missing rate warnings, Override permissions)
L. Booking Receipt & Billing (PDF download, Print, Reprint, WhatsApp share link, Receipt history, Legal terminology)
M. Vendor Collection Management (Full, Partial, Advance, Refunds, Duplicate prevention)
N. Dispatch Management (Multi-dispatch, Multi-destination, Partial dispatch, Challan PDF, LR/E-Way Bill)
O. Transporter Expense & Payment Management (Transport, Loading, Unloading, Additional charges, Partial/Full payments)
P. Delivery Management (Delivered/Pending quantities, Status workflow, Proof of delivery, Signature/Images)
Q. Expense Management (Categories, Booking/Dispatch allocation, Attachments)
R. Profit & Loss Management (Gross & Net Profit across booking, destination, product, transporter, route, daily/monthly/yearly)
S. Vendor & Transporter Ledgers (Double-entry style ledger tracking)
T. Reports & Analytics (13 filterable reports with PDF and Excel exports)

---

6. DATABASE ARCHITECTURE

Normalized relational MySQL database with primary keys, foreign keys, unique constraints, indexes, decimal precision, timestamps, soft deletes, transactions, migrations, models, relationships, factories, and seeders.

---

7. BUSINESS RULES & VALIDATION

All 20 core business rules enforced at database, service, request, and policy levels.

---

8. SECURITY

CSRF, Auth middleware, RBAC permissions, server-side validation, Eloquent/query bindings, XSS protection, secure uploads, password hashing, rate limiting, audit trails, environment-based secrets.

---

9. TESTING & DEBUGGING

Automated feature and unit tests covering Auth, RBAC, Vendors, Bookings, Multi-destination, Rate Engine, Dispatches, Deliveries, Finance/P&L, Refunds, Cancellations, and Reports/Exports.

---

10. SEEDER & DEMO DATA

10 Vendors, 10 Products, 10 Cities, 5 Transporters, 10 Vehicles, multiple Vendor & Transporter Rates, 20 Bookings, Dispatches, Deliveries, Payments, Expenses (including Raipur, Durg, Bhilai, Bilaspur, Korba).

---

11-14. UX, DOCUMENTATION, WORKFLOW & ACCEPTANCE CRITERIA

Full CRUD UX, reusable Blade components, complete documentation suite (`README.md`, `INSTALLATION.md`, `DATABASE_SCHEMA.md`, `BUSINESS_LOGIC.md`, `USER_GUIDE.md`, `TESTING_REPORT.md`, `DEPLOYMENT_GUIDE.md`), and end-to-end verification.
```

---

## Implementation Progress & Work Summary

All 8 phases of the Master Project Prompt have been designed, implemented, seeded, and verified:

### 1. Project & Stack Setup
- Scaffolded **Laravel 12** (`v12.12.2` / framework `v12.76.0`) on PHP 8.2.12 with MySQL/MariaDB (`logistic_billing`).
- Installed **DomPDF** (`barryvdh/laravel-dompdf` v3.1.2) for Booking Receipts, Payment Receipts, Dispatch Challans, and Report PDFs.
- Installed **OpenSpout** (`openspout/openspout` v4.28.5) for native `.xlsx` Excel report exports.
- Configured **Vite 7 + Bootstrap 5.3.3 + Bootstrap Icons + Chart.js 4.4.4** (`resources/css/app.css`, `resources/js/app.js`, `vite.config.js`).

### 2. Normalized Database Architecture (`database/migrations/`)
Created 5 domain migration files (plus Laravel's base tables) covering 30+ normalized tables with foreign keys, composite indexes, `DECIMAL(14,2)` / `DECIMAL(12,3)` precision, timestamps, and soft deletes:
- **RBAC, Settings & Audit:** `roles`, `permissions`, `role_permission`, extended `users` (`role_id`, `phone`, `is_active`, `last_login_at`, `deleted_at`), `audit_logs`, `settings`.
- **Masters & Geography:** `states`, `cities`, `locations`, `vendors`, `product_categories`, `units`, `products`, `transporters`, `vehicles`, `documents`.
- **Rate Masters:** `vendor_rates`, `transporter_rates`.
- **Bookings & Billing:** `bookings`, `booking_destinations`, `booking_items` (with immutable rate snapshots), `booking_charges`, `booking_payments`, `receipts`, `invoices`.
- **Operations & Finance:** `dispatches`, `dispatch_items`, `deliveries`, `delivery_items`, `transporter_expenses`, `transporter_payments`, `expense_categories`, `expenses`, `ledger_entries`.

### 3. Domain Services (`app/Services/`)
- `RateCalculationService`: `bcmath`-based exact decimal pricing supporting `per_piece`, `per_kg`, `per_ton`, `per_bag`, `per_box`, `per_trip`, and `fixed` rates, minimum charges, vendor/transporter specificity scoring, and missing-rate warnings.
- `BookingService`: Multi-destination, multi-product booking creation inside `DB::transaction`, immutable rate snapshots, authorized override validation with reason, automatic vendor ledger debit posting, receipt generation, and cancellation reversal.
- `DispatchService` & `DeliveryService`: `lockForUpdate()` concurrency-safe partial dispatch and partial/full delivery workflows preventing excess quantities, auto-generating `TransporterExpense` liabilities and Transporter Ledger entries.
- `PaymentService` & `TransporterPaymentService`: Vendor collections, advances, refunds, and transporter bill settlements with `idempotency_key` duplicate prevention.
- `LedgerService`, `ProfitLossService`, `SequenceService`, and `AuditService`.

### 4. Controllers, RBAC, UI & Reports (`app/Http/Controllers/`, `resources/views/`)
- **Auth & RBAC:** Throttled login/logout, password reset, `EnsureUserIsActive` and `RequirePermission` middlewares, dynamic Gate checks, User CRUD & activate/deactivate, Role Permission Matrix editor, Company/GST Settings, Audit Logs viewer.
- **Dashboard (`DashboardController`):** 17 real-time KPIs + 4 Chart.js visualizations (Daily Bookings, Monthly Collections vs Net Profit, City-wise Dispatches) + Route-wise Profitability + Recent Bookings, Payments & Pending Deliveries.
- **Master Modules:** Vendors (with document uploads, safe deletion & From-Date to To-Date Complete Vendor Statement PDF export via `VendorStatementService`), Products/Categories/Units (custom units), Cities & Locations (Pickup/Delivery/Warehouse/Both), Transporters, Vehicles, Vendor Rate Master, Transporter Rate Master.
- **Bookings & Receipts:** Dynamic multi-destination/multi-product booking builder with live `/api/rates/calculate` AJAX rate lookup, printable & downloadable PDF Booking/Payment Receipts, reprint tracking, WhatsApp shareable document links (`/share/receipt/{token}`), and GST Tax Invoice generation (only when GST is configured).
- **Dispatch, Delivery & Finance:** Partial dispatch builder, Dispatch Challan PDF, Delivery & POD/Signature upload, Transporter Billing & settlement, Operational Expenses allocation, Vendor & Transporter Double-Entry Ledgers, Profit & Loss analytics (Booking, Route, Product, Transporter, Monthly).
- **Reports (`ReportController`):** All 13 filterable ERP reports with DomPDF PDF export and OpenSpout `.xlsx` Excel export.

### 5. SaaS Multi-Tenancy, Subscription, Payment Gateway, UI/UX & SEO (`app/Support/`, `app/Services/`, `resources/views/public/`, `resources/views/super_admin/`, `resources/views/subscription/`)
- **Multi-Tenant Company Isolation:** Added `TenantContext` + `BelongsToCompany` global Eloquent scope & auto-stamping across 20+ domain models (`Vendor`, `Product`, `Transporter`, `Vehicle`, `Booking`, `BookingPayment`, `Receipt`, `Invoice`, `Dispatch`, `Delivery`, `TransporterExpense`, `TransporterPayment`, `Expense`, `LedgerEntry`, `AuditLog`, etc.), tenant-scoped `Setting` and `SequenceService::next()`, plus isolated per-company JSON database backups (`CompanyBackupService`).
- **Subscription Lifecycle & Graceful Expiry:** Added 6 seeded subscription tiers (1 Month, 2 Months, 3 Months, 6 Months, 1 Year, 2 Years), `SubscriptionOffer` coupons/banners (`LAUNCH20`), automated 7/3/1-day & expired `SaasNotification` generation (`syncExpiryNotifications`), non-blocking expiry mode (daily booking creation, report viewing & printing continue working; Excel `.xlsx`, Report PDF exports & cloud backups lock with `subscription.premium` upgrade modal & backend `User::hasPermission` enforcement).
- **Razorpay Checkout, HMAC Verification & Webhook:** Order creation, HMAC-SHA256 verification (`verifyRazorpaySignature`), webhook endpoint (`/webhooks/razorpay`), atomic subscription activation/extension, PDF subscription invoice download, and automatic permission restoration upon payment.
- **Super Admin Platform (`super-admin.*`):** Dedicated SaaS command dashboard, company registration (`CMP-xxxx`, auto-generated admin login & password, isolated workspace initialization via `CompanyRegistrationService`), company suspend/activate/upgrade, plan & offer management, isolated company backups, and SaaS subscription revenue analytics.
- **Company Staff Management & Login:** Username/Login ID + Email dual-field authentication (`LoginController`), per-staff `staff_code`, `department`, `designation`, and granular module-wise custom permission overrides (`user_permission`).
- **5-Step Booking Wizard & Soft UI SaaS Dashboard:** Multi-step progress wizard in `bookings/create` (1. Vendor & Pickup -> 2. Destinations & Products -> 3. Schedule & Notes -> 4. Payment & Charges -> 5. Review & Confirm) with Save Draft (`is_draft`), localStorage auto-save/resume, inline validation, and redesigned Soft UI KPI/Chart/Countdown dashboard (`dashboard.blade.php`).
- **Public SEO Website:** SEO landing pages (`/plans`, `/pricing`, `/features`, `/signup`), Open Graph / Twitter cards, JSON-LD `SoftwareApplication` schema, dynamic `/sitemap.xml`, `/robots.txt`, and `noindex, nofollow` on private/admin/login views.

### 6. Automated Testing & Seeders (`database/seeders/`, `tests/`)
- Seeded 6 Subscription Plans, `LAUNCH20` offer, Primary Tenant (`CMP-0001`), Platform Super Admin + 6 tenant role accounts (`users=7`), 10 Vendors, 10 Products, 10 Cities (Raipur, Durg, Bhilai, Bilaspur, Korba, etc.), 5 Transporters, 10 Vehicles, route rates, 20 Bookings (including multi-destination/multi-product), Dispatches, Deliveries, Payments, Operational Expenses, and Ledger Entries.
- Verified with PHPUnit (`php artisan test`): **25 passed (385 assertions)** across Unit and Feature suites (including date-range single-vendor complete PDF statement export, multi-tenant isolation, zero-record empty tenant smoke checks, 7/3/1-day expiry notifications, graceful expired restrictions, Razorpay HMAC/webhook activation & auto-restoration, staff custom RBAC, Super Admin platform tools, CRUD mutations, and SEO routes).

---

## Project Documentation Index

- [README.md](README.md) — Project overview, Master Prompt, and complete work log
- [INSTALLATION.md](INSTALLATION.md) — Environment and local installation guide
- [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) — Normalized ERD, tables, keys, and snapshot rationale
- [BUSINESS_LOGIC.md](BUSINESS_LOGIC.md) — Rate engine, multi-destination booking, partial dispatch/delivery, ledger & P&L formulas
- [USER_GUIDE.md](USER_GUIDE.md) — Role-by-role operational manual
- [TESTING_REPORT.md](TESTING_REPORT.md) — Automated test suite and verification output
- [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) — Production server, security hardening, and backup guide

---

## Quick Start & Installation

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# Configure MySQL DB_DATABASE=logistic_billing in .env
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

- **Super Admin Login:** `superadmin@logisticserp.local` (or `superadmin`) / `Admin@12345`
- **Primary Tenant Admin Login (`CMP-0001`):** `admin@logisticserp.local` (or `admin`) / `Admin@12345` (see [INSTALLATION.md](INSTALLATION.md) for all role demo accounts).
- **Public Pricing & Signup URLs:** `/plans`, `/features`, `/signup`, `/sitemap.xml`, `/robots.txt`
- **Run Tests:** `php artisan test`

