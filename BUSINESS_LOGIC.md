# Business Logic & Engineering Architecture — Logistics & Transport ERP

## 1. Core Freight Brokerage Model

The company provides transportation and product-booking services for vendors without purchasing their inventory:
- **Vendor Collection (Revenue):** Charged to the vendor based on `VendorRate` rules (or authorized override).
- **Transporter Cost (Liability):** Paid to external transporters based on `TransporterRate` rules and actual dispatch costs.
- **Operational Expenses:** Additional loading, unloading, labour, packaging, fuel, or overhead expenses.

### Profit Formulas

```text
Gross Profit = Vendor Transportation Charges (Subtotal + Extra Charges) - Effective Transporter Cost
Net Profit   = Gross Profit - Operational Expenses
```

- Revenue and profit are **accrual-based** (calculated from booked charges, actual transporter bills, and expenses—not merely cash collected).
- Cancelled bookings are excluded from gross revenue and reverse their vendor ledger debit via a credit adjustment entry.

---

## 2. Automatic Rate Calculation Engine (`App\Services\RateCalculationService`)

1. **Exact Monetary Arithmetic:** All calculations use PHP `bcmath` (`bcmul`, `bcadd`, `bcsub`, `bcdiv`, `bccomp`) and `DECIMAL` database columns—never IEEE-754 floating-point arithmetic.
2. **Priority Specificity Matching:**
   - Vendor-specific (or Transporter-specific) + Product-specific + Route
   - Party-specific + General Product + Route
   - Standard Route + Product-specific
   - Standard Route + General Product
   - Filtered by `status = 'active'` and `effective_from <= booking_date <= effective_to` (or null).
3. **Quantity vs Fixed Calculation:**
   - `per_piece`, `per_kg`, `per_ton`, `per_bag`, `per_box`: `max(quantity × rate_amount, minimum_charge)`
   - `per_trip`, `fixed`: `max(rate_amount, minimum_charge)`
4. **Missing Rates & Overrides:**
   - Missing route rates return explicit warnings and never default silently to `₹0`.
   - Manual overrides require the `bookings.override_rate` permission and a mandatory non-empty `override_reason`, logged to `audit_logs`.

---

## 3. Multi-Destination Bookings, Partial Dispatches & Deliveries

- **Multi-Destination Bookings:** One booking (`BK-xxxx`) contains `1..N` `booking_destinations`, each with its own destination city, receiver, address, and `1..M` `booking_items`.
- **Concurrency-Safe Dispatching (`DispatchService`):**
  - Executed inside `DB::transaction()` with `lockForUpdate()` on `booking_items`.
  - Enforces `dispatched_quantity <= quantity - already_dispatched_quantity`.
  - Automatically creates a `TransporterExpense` payable liability and posts a Credit entry to the Transporter Ledger.
- **Concurrency-Safe Deliveries (`DeliveryService`):**
  - Uses `lockForUpdate()` on `dispatch_items`.
  - Enforces `delivered + damaged + returned <= dispatched - already_delivered`.
  - Automatically syncs statuses across `dispatches`, `booking_destinations`, and `bookings` (`partially_delivered`, `delivered`, `failed_delivery`, `returned`).

---

## 4. Double-Entry Ledgers & Duplicate Transaction Guards

- **Vendor Ledger (`LedgerService::postVendorEntry`):**
  - Debit increases vendor receivable (Booking Charge, Refund).
  - Credit decreases vendor receivable (Collection, Advance, Cancellation Reversal).
- **Transporter Ledger (`LedgerService::postTransporterEntry`):**
  - Credit increases transporter payable (Dispatch Freight Liability).
  - Debit decreases transporter payable (Transporter Payment).
- **Duplicate Prevention:** `bookings`, `booking_payments`, and `transporter_payments` enforce unique `idempotency_key` tokens plus reference/amount/date duplication checks.
