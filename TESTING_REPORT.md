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
| MySQL Fresh Migration & Seeding | `php artisan migrate:fresh --seed --ansi` | Passed (all 8 migrations & 3 seeders) |
| Frontend Asset Build | `npm.cmd run build` | Passed (`124 modules transformed` in 2.69s) |
| Automated Test Suite | `php artisan test --ansi` | **16 passed (168 assertions)** in 9.86s |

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
   - All 37 primary ERP GET routes, detail pages, Dispatch Challan PDF, WhatsApp shareable receipt route, `/api/rates/calculate` JSON endpoint, and all 13 filtered report types verified (`200 OK`)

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
