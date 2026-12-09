# Testing & Verification Report — Logistics & Transport Management ERP

## 1. Environment & Toolchain Verified

- **PHP:** 8.2.12 (`C:\xampp\php\php.exe`)
- **Laravel Framework:** v12.76.0 (`laravel/laravel` v12.12.2)
- **Database (Runtime / Seeding):** MariaDB 10.4.32 (`logistic_billing`)
- **Database (PHPUnit Suite):** SQLite `:memory:` (`RefreshDatabase`)
- **Frontend Bundler:** Vite v7.3.8 + Bootstrap 5.3.3 + Bootstrap Icons 1.11.3 + Chart.js 4.4.4

---

## 2. Checks Executed

| Check | Command | Result |
|---|---|---|
| Composer Manifest Validation | `composer validate --no-check-publish` | Passed (`./composer.json is valid`) |
| PHP Syntax Lint | `php -l` across `app/`, `database/`, `routes/`, `tests/` | Passed (`PHP syntax OK`) |
| MySQL Fresh Migration & Seeding | `php artisan migrate:fresh --seed --ansi` | Passed (all 10 migrations & 4 seeders; 6 plans, 1 company, 7 users, 20 bookings) |
| Blade Template Compilation | `php artisan view:cache && php artisan view:clear` | Passed (all `.blade.php` templates compiled cleanly) |
| Frontend Asset Build | `npm.cmd run build` | Passed (`124 modules transformed` in 2.33s) |
| Automated Test Suite | `php artisan test --ansi` | **25 passed (385 assertions)** in 28.49s |

---

## 3. Automated Test Coverage Summary

1. **`Tests\Unit\RateCalculationServiceTest`**
   - Quantity-based `per_piece`, `per_kg` decimal calculations (`bcmath`)
   - Minimum charge enforcement
   - Fixed and `per_trip` rate calculations
2. **`Tests\Feature\AuthenticationAndRbacTest`**
   - Guest redirect to `/login`
   - Active user login & logout
   - Inactive user login rejection
   - Role-based access control across `viewer`, `booking_staff`, and `admin`
3. **`Tests\Feature\VendorManagementTest`**
   - Vendor creation, update, and search filtering
   - Server-side validation enforcement
   - Particular Vendor date-range (`from_date` to `to_date`) complete PDF statement view, download, Reports PDF integration, and date validation
4. **`Tests\Feature\BookingAndRateEngineTest`**
   - Single-product booking calculation (4 pcs × ₹40 = ₹160 vendor, ₹100 transporter, ₹60 profit)
   - Multi-destination + multi-product booking with fixed and minimum charges
   - Historical rate snapshot preservation after master rate update
   - Missing rate override authorization, mandatory reason, and duplicate `idempotency_key` rejection
5. **`Tests\Feature\DispatchAndDeliveryTest`**
   - Excess dispatch quantity prevention
   - Partial dispatch across multiple transporters (`partially_dispatched` → `dispatched`)
   - Excess delivery quantity prevention
   - Partial delivery, full delivery, and `failed_delivery` status tracking
6. **`Tests\Feature\FinanceProfitAndReportsTest`**
   - Vendor partial collections + duplicate payment prevention + refunds
   - Transporter partial payments
   - Operational expense allocation & exact Gross/Net Profit calculation (₹160 − ₹100 = ₹60 gross, − ₹10 = ₹50 net)
   - Booking cancellation ledger reversal
   - Receipt PDF (`application/pdf`), Report PDF, and Excel (`.xlsx`) downloads
7. **`Tests\Feature\SmokeAndRoutesTest`**
   - All core ERP GET routes, detail pages, Dispatch Challan PDF, WhatsApp shareable receipt route, `/api/rates/calculate` JSON endpoint, and all 13 filtered report types verified (`200 OK`)
8. **`Tests\Feature\SaasSubscriptionAndMultiTenancyTest`**
   - Public SEO routes (`/plans`, `/pricing`, `/features`, `/signup`), JSON-LD schema, `/sitemap.xml`, `/robots.txt`, and `noindex, nofollow` on `/login`
   - Self-service company registration (`CMP-0002`, 14-day trial) and strict cross-tenant isolation (`Vendor B` hidden from Company A listing and `404` on direct access)
   - Company Admin staff creation (`STF-xxxx`, `username`), login via `username`, and custom module permissions (`bookings.*` allowed, `expenses`/`users` blocked `403`)
   - 3-day expiry countdown & `saas_notifications` deduplication; graceful expiry allowing login/dashboard/draft bookings/draft confirmation/report viewing while blocking `/reports/excel`, `/reports/pdf`, JSON (`402`), and backups (`subscription_restricted`)
   - Razorpay checkout with `LAUNCH20` coupon, invalid HMAC rejection, payment failure handling, webhook `payment.captured` HMAC verification, invoice PDF generation, and automatic permission restoration
   - Super Admin access guard (`403` for non-superadmin), company registration, isolated company backup download, offer create/toggle, and company suspension blocking workspace access (`redirect('/login')`)
9. **`Tests\Feature\FullApplicationEndToEndTest`**
   - Every detail, edit, PDF, API, and Super Admin GET route verified (`200 OK`)
   - Newly registered company with **zero records** verified across all 41 ERP, Finance, Report, Export, and SaaS pages (`200 OK`)
   - Inline Category/Unit/City creation, coupon preview JSON endpoint, notification read, GST Tax Invoice generation, booking & dispatch status updates, expense CRUD, and Super Admin company upgrade / plan update verified end-to-end

---

## 4. Verified Seeded MySQL Row Counts (`logistic_billing`)

| Table | Seeded Rows |
|---|---|
| `vendors` | 10 |
| `products` | 10 |
| `cities` | 10 |
| `transporters` | 5 |
| `vehicles` | 10 |
| `bookings` | 20 |
| `dispatches` | 19 |
| `deliveries` | 14 |
| `booking_payments` | 14 |
| `transporter_payments` | 12 |
| `expenses` | 10 |
| `ledger_entries` | 66 |
