# User Guide — Logistics & Transport Management ERP

## 1. Navigation & Roles

After signing in at `/login`, the left sidebar shows modules permitted for your role:
- **Super Admin / Admin:** Full access to Dashboard, Bookings, Dispatches, Deliveries, Finance, Masters, Rates, Reports, Users, Roles, Settings, and Audit Logs.
- **Manager:** Operations, Rate Overrides, Booking Cancellations, Profit & Loss, and Reports.
- **Booking Staff:** Creating multi-destination bookings, viewing rates, and printing/sharing booking receipts.
- **Dispatch Staff:** Creating partial/full dispatches, generating Dispatch Challan PDFs, and recording Deliveries & POD uploads.
- **Accounts Staff:** Recording Vendor Collections/Refunds, settling Transporter Bills, recording Operational Expenses, viewing Ledgers, and exporting Reports.
- **Viewer:** Read-only monitoring across operations and reports.

---

## 2. Day-to-Day Operational Workflow

### Step 1: Configure Masters & Rates
1. Add **Vendors** (`Masters & Rates → Vendors`) and upload GST/PAN/Agreements if needed.
2. Add **Products & Units** (`Products & Units`) — supports Piece, Box, Bag, KG, Ton, and custom units.
3. Configure **Vendor Rate Master** (what you charge vendors) and **Transporter Rate Master** (what external transporters charge you) separately per route.

### Step 2: Create a Product Booking
1. Go to **Bookings → New Booking**.
2. Select the **Vendor** and **Pickup City/Address**.
3. Add one or more **Destination Groups** (e.g., Durg, Bilaspur, Bhilai) with receiver contact details.
4. Add one or more **Products** inside each destination. The Rate Engine automatically calculates Vendor Charges, Transporter Cost, and Estimated Gross Profit.
5. Optionally record an initial payment and click **Confirm & Save Booking**.
6. From the Booking details page, download the **Booking Receipt PDF**, print it, or click **Share on WhatsApp** to send the verified document link.

### Step 3: Dispatch & Challan
1. Open **Dispatches → Create Dispatch** (or click **Create Dispatch** on a Booking).
2. Select the Booking and Destination Group, assign a **Transporter & Vehicle**, enter LR/Bilty and E-Way Bill numbers, and enter full or partial dispatch quantities.
3. Download the **Dispatch Challan PDF** for the driver. The transporter's payable bill is automatically created in **Transporter Billing**.

### Step 4: Delivery & Proof of Delivery (POD)
1. Open **Deliveries & POD → Record Delivery** (or click **Record Delivery / POD** on a Dispatch).
2. Enter delivered, damaged, or returned quantities and upload POD / receiver signature images.

### Step 5: Collections, Transporter Payments, Expenses & Reports
1. Record vendor collections, advances, or refunds in **Vendor Collections**.
2. Settle transporter bills (partial or full) in **Transporter Billing**.
3. Log loading/labour/fuel costs in **Operational Expenses** (optionally linked to a Booking or Dispatch for Net Profit allocation).
4. Inspect **Vendor Ledger**, **Transporter Ledger**, **Profit & Loss**, and export any of the **13 ERP Reports** to **PDF** or **Excel (.xlsx)**.
