# Database Schema Architecture — Logistics & Transport Management ERP

The ERP uses a normalized relational MySQL/MariaDB schema (`utf8mb4_unicode_ci`) with foreign key constraints, composite lookup indexes, `DECIMAL(14,2)` / `DECIMAL(12,3)` monetary and quantity columns, timestamps, and soft deletes on core entities.

---

## 1. Entity Groups & Tables

### A. Security, RBAC, Settings & Audit
- `roles` (`id`, `name`, `slug`, `description`, `is_system`)
- `permissions` (`id`, `name`, `slug`, `module`, `description`)
- `role_permission` (`role_id`, `permission_id` — unique composite)
- `users` (`id`, `role_id` FK, `name`, `email` unique, `phone`, `password`, `is_active`, `last_login_at`, `deleted_at`)
- `audit_logs` (`id`, `user_id` FK, `action`, `auditable_type`, `auditable_id`, `old_values` JSON, `new_values` JSON, `description`, `ip_address`, `user_agent`, `created_at`)
- `settings` (`id`, `key` unique, `value`, `group`, `type`, `label`)

### B. Geography & Master Data
- `states` (`id`, `name` unique, `code`, `is_active`)
- `cities` (`id`, `state_id` FK, `name`, `code`, `is_active` — unique `[state_id, name]`)
- `locations` (`id`, `city_id` FK, `location_name`, `pin_code`, `full_address`, `contact_person`, `contact_number`, `location_type` enum `pickup|delivery|warehouse|both`, `is_active`, `deleted_at`)
- `vendors` (`id`, `vendor_code` unique, `vendor_name`, `contact_person`, `mobile`, `alternate_mobile`, `email`, `gst_number`, `pan_number`, `state_id` FK, `city_id` FK, `pin_code`, `full_address`, `opening_balance` decimal(14,2), `opening_balance_type`, `payment_terms`, `status`, `remarks`, `deleted_at`)
- `product_categories` (`id`, `name` unique, `description`, `is_active`)
- `units` (`id`, `name` unique, `short_code` unique, `allows_decimal`, `is_active`)
- `products` (`id`, `product_code` unique, `product_name`, `category_id` FK, `unit_id` FK, `hsn_code`, `description`, `status`, `deleted_at`)
- `transporters` (`id`, `transporter_code` unique, `transporter_name`, `company_name`, `mobile`, `alternate_mobile`, `email`, `gst_number`, `city_id` FK, `address`, `opening_balance` decimal(14,2), `opening_balance_type`, `payment_terms`, `status`, `remarks`, `deleted_at`)
- `vehicles` (`id`, `transporter_id` FK, `vehicle_number` unique, `vehicle_type`, `vehicle_capacity`, `driver_name`, `driver_mobile`, `registration_details`, `status`, `deleted_at`)
- `documents` (`id`, polymorphic `documentable_type` + `documentable_id`, `title`, `document_type`, `file_path`, `original_name`, `mime_type`, `file_size`, `uploaded_by` FK)

### C. Rate Masters (Vendor Charges vs Transporter Costs Separated)
- `vendor_rates` (`id`, `vendor_id` nullable FK, `origin_city_id` FK, `destination_city_id` FK, `product_id` nullable FK, `unit_id` nullable FK, `rate_type`, `rate_amount` decimal(12,2), `minimum_charge` decimal(12,2), `effective_from`, `effective_to`, `status`, `remarks`, `deleted_at`)
- `transporter_rates` (`id`, `transporter_id` nullable FK, `origin_city_id` FK, `destination_city_id` FK, `product_id` nullable FK, `unit_id` nullable FK, `rate_type`, `rate_amount` decimal(12,2), `minimum_charge` decimal(12,2), `effective_from`, `effective_to`, `status`, `remarks`, `deleted_at`)

### D. Multi-Destination Bookings, Payments, Receipts & Tax Invoices
- `bookings` (`id`, `booking_number` unique, `booking_date`, `vendor_id` FK, `vendor_mobile`, `pickup_city_id` FK, `pickup_location_id` FK, `pickup_address`, `booking_staff_id` FK, `expected_dispatch_date`, `expected_delivery_date`, `status`, `total_quantity`, `subtotal_vendor_charges`, `extra_charges`, `tax_amount`, `total_vendor_amount`, `estimated_transporter_cost`, `actual_transporter_cost`, `allocated_expenses`, `paid_amount`, `refunded_amount`, `balance_amount`, `notes`, `cancellation_reason`, `cancelled_at`, `cancelled_by` FK, `share_token` unique, `idempotency_key` unique, `deleted_at`)
- `booking_destinations` (`id`, `booking_id` FK, `destination_city_id` FK, `destination_location_id` FK, `destination_address`, `receiver_name`, `receiver_mobile`, `expected_delivery_date`, `vendor_charge_subtotal`, `transporter_cost_subtotal`, `status`, `notes`)
- `booking_items` (`id`, `booking_id` FK, `booking_destination_id` FK, `product_id` FK, `unit_id` FK, `description`, `quantity` decimal(12,3), `dispatched_quantity`, `delivered_quantity`, `vendor_rate_id` FK, `transporter_rate_id` FK, `vendor_rate_type`, `vendor_rate_amount`, `vendor_minimum_charge`, `vendor_charge`, `transporter_rate_type`, `transporter_rate_amount`, `transporter_minimum_charge`, `transporter_cost`, `is_vendor_rate_overridden`, `is_transporter_rate_overridden`, `override_reason`, `overridden_by` FK, `item_profit`)
- `booking_charges` (`id`, `booking_id` FK, `booking_destination_id` nullable FK, `charge_type`, `description`, `amount`, `is_taxable`)
- `booking_payments` (`id`, `receipt_number` unique, `vendor_id` FK, `booking_id` nullable FK, `transaction_type` enum `collection|advance|refund|adjustment`, `amount`, `payment_date`, `payment_mode`, `transaction_reference`, `idempotency_key` unique, `received_by` FK, `notes`, `status`, `deleted_at`)
- `receipts` (`id`, `receipt_number` unique, `receipt_type` enum `booking_receipt|payment_receipt|consignment_note|tax_invoice`, `booking_id` FK, `booking_payment_id` FK, `vendor_id` FK, `issued_by` FK, `issued_at`, `reprint_count`, `last_printed_at`, `share_token` unique, `metadata` JSON)
- `invoices` (`id`, `invoice_number` unique, `booking_id` FK, `vendor_id` FK, `invoice_date`, `subtotal`, `cgst_rate`, `cgst_amount`, `sgst_rate`, `sgst_amount`, `igst_rate`, `igst_amount`, `total_amount`, `gstin_company`, `gstin_vendor`, `status`, `created_by` FK, `deleted_at`)

### E. Dispatch, Delivery, Transporter Liabilities, Expenses & Ledgers
- `dispatches` (`id`, `dispatch_number` unique, `booking_id` FK, `booking_destination_id` FK, `transporter_id` FK, `vehicle_id` FK, `driver_name`, `driver_mobile`, `dispatch_date`, `lr_number`, `eway_bill_number`, `actual_transport_cost`, `status`, `dispatched_by` FK, `notes`, `deleted_at`)
- `dispatch_items` (`id`, `dispatch_id` FK, `booking_item_id` FK, `dispatched_quantity`, `delivered_quantity`, `unit_transport_cost`, `line_transport_cost`)
- `deliveries` (`id`, `delivery_number` unique, `dispatch_id` FK, `delivery_date`, `receiver_name`, `receiver_mobile`, `delivery_status`, `pod_path`, `signature_path`, `remarks`, `recorded_by` FK, `deleted_at`)
- `delivery_items` (`id`, `delivery_id` FK, `dispatch_item_id` FK, `delivered_quantity`, `damaged_quantity`, `returned_quantity`, `remarks`)
- `transporter_expenses` (`id`, `transporter_id` FK, `dispatch_id` unique FK, `transport_amount`, `loading_charges`, `unloading_charges`, `additional_charges`, `total_amount`, `paid_amount`, `balance_amount`, `expense_date`, `status`, `remarks`, `created_by` FK, `deleted_at`)
- `transporter_payments` (`id`, `voucher_number` unique, `transporter_id` FK, `transporter_expense_id` nullable FK, `amount`, `payment_date`, `payment_mode`, `transaction_reference`, `idempotency_key` unique, `paid_by` FK, `notes`, `deleted_at`)
- `expense_categories` (`id`, `name` unique, `description`, `is_active`)
- `expenses` (`id`, `expense_number` unique, `expense_category_id` FK, `expense_date`, `amount`, `booking_id` nullable FK, `dispatch_id` nullable FK, `payment_mode`, `reference_number`, `description`, `attachment_path`, `created_by` FK, `deleted_at`)
- `ledger_entries` (`id`, `account_type` enum `vendor|transporter`, `account_id`, `entry_date`, `reference_type`, `reference_id`, `voucher_number`, `particulars`, `debit`, `credit`, `balance_after`, `created_by` FK)

---

## 2. Historical Snapshot Rationale

In `booking_items`, `vendor_rate_type`, `vendor_rate_amount`, `vendor_minimum_charge`, `vendor_charge`, `transporter_rate_type`, `transporter_rate_amount`, and `transporter_cost` are persisted at booking creation time even though `vendor_rate_id` / `transporter_rate_id` reference the master rate tables. This guarantees that **future edits to rate masters never retroactively alter historical bookings, receipts, or realized profit calculations**. Similarly, `booking_items` directly references `booking_destination_id` to preserve normalized single-source-of-truth per destination line without duplicating item records.
