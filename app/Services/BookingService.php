<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingDestination;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly RateCalculationService $rateCalculator,
        private readonly LedgerService $ledgerService,
    ) {}

    /**
     * Create a multi-destination, multi-product booking with immutable rate snapshots.
     */
    public function createBooking(array $data, ?User $actor = null): Booking
    {
        $user = $actor ?? Auth::user();

        if (! empty($data['idempotency_key'])) {
            $existing = Booking::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'Duplicate booking submission detected (Booking '.$existing->booking_number.').',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $user) {
            $vendor = Vendor::findOrFail($data['vendor_id']);
            $companyId = \App\Support\TenantContext::id() ?? $user?->company_id ?? $vendor->company_id;
            $prevTenant = \App\Support\TenantContext::id();
            if ($companyId && $prevTenant === null) {
                \App\Support\TenantContext::setCompanyId($companyId);
            }

            try {
            $bookingNumber = SequenceService::next('bookings', 'booking_number', 'BK-', 4);
            $bookingDate = $data['booking_date'];
            $pickupCityId = (int) $data['pickup_city_id'];

            $isDraft = (bool) ($data['is_draft'] ?? false);

            $booking = Booking::create([
                'company_id' => $companyId,
                'booking_number' => $bookingNumber,
                'booking_date' => $bookingDate,
                'vendor_id' => $vendor->id,
                'vendor_mobile' => $data['vendor_mobile'] ?? $vendor->mobile,
                'pickup_city_id' => $pickupCityId,
                'pickup_location_id' => $data['pickup_location_id'] ?? null,
                'pickup_address' => $data['pickup_address'],
                'booking_staff_id' => $user?->id ?? $data['booking_staff_id'],
                'expected_dispatch_date' => $data['expected_dispatch_date'] ?? null,
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $isDraft ? 'booked' : ($data['status'] ?? 'received'),
                'is_draft' => $isDraft,
                'notes' => $data['notes'] ?? null,
                'share_token' => Str::random(40),
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $totalQuantity = '0.000';
            $subtotalVendor = '0.00';
            $estimatedTransporter = '0.00';
            $extraChargesTotal = '0.00';

            foreach ($data['destinations'] as $destIndex => $destData) {
                $destCityId = (int) $destData['destination_city_id'];
                $destination = BookingDestination::create([
                    'booking_id' => $booking->id,
                    'destination_city_id' => $destCityId,
                    'destination_location_id' => $destData['destination_location_id'] ?? null,
                    'destination_address' => $destData['destination_address'],
                    'receiver_name' => $destData['receiver_name'],
                    'receiver_mobile' => $destData['receiver_mobile'],
                    'expected_delivery_date' => $destData['expected_delivery_date'] ?? $booking->expected_delivery_date,
                    'status' => $booking->status,
                    'notes' => $destData['notes'] ?? null,
                ]);

                $destVendorSubtotal = '0.00';
                $destTransporterSubtotal = '0.00';

                foreach ($destData['items'] as $itemIndex => $itemData) {
                    $product = Product::findOrFail($itemData['product_id']);
                    $unitId = (int) ($itemData['unit_id'] ?? $product->unit_id);
                    $qty = $this->rateCalculator->normalizeDecimal((string) $itemData['quantity'], 3);

                    if (bccomp($qty, '0.000', 3) <= 0) {
                        throw ValidationException::withMessages([
                            "destinations.{$destIndex}.items.{$itemIndex}.quantity" => 'Quantity must be greater than zero.',
                        ]);
                    }

                    $resolved = $this->rateCalculator->calculateLine(
                        $pickupCityId,
                        $destCityId,
                        $product->id,
                        $unitId,
                        $qty,
                        $vendor->id,
                        $itemData['transporter_id'] ?? null,
                        $bookingDate
                    );

                    // Vendor rate resolution or authorized override
                    $vendorOverridden = (bool) ($itemData['is_vendor_rate_overridden'] ?? false);
                    $transporterOverridden = (bool) ($itemData['is_transporter_rate_overridden'] ?? false);

                    if ($vendorOverridden || ! $resolved['vendor_rate_found']) {
                        $this->ensureCanOverrideRate($user, $itemData['override_reason'] ?? null, "destinations.{$destIndex}.items.{$itemIndex}");
                        $vRateType = $itemData['vendor_rate_type'] ?? 'per_piece';
                        $vRateAmt = $this->rateCalculator->normalizeDecimal((string) ($itemData['vendor_rate_amount'] ?? '0'), 2);
                        $vMin = $this->rateCalculator->normalizeDecimal((string) ($itemData['vendor_minimum_charge'] ?? '0'), 2);
                        $vCharge = $this->rateCalculator->computeCharge($qty, $vRateType, $vRateAmt, $vMin);
                        $vendorOverridden = true;
                        $vRateId = null;
                    } else {
                        $vr = $resolved['vendor_rate'];
                        $vRateId = $vr['id'];
                        $vRateType = $vr['rate_type'];
                        $vRateAmt = $vr['rate_amount'];
                        $vMin = $vr['minimum_charge'];
                        $vCharge = $vr['calculated_charge'];
                    }

                    // Transporter rate resolution or authorized override
                    if ($transporterOverridden || ! $resolved['transporter_rate_found']) {
                        $this->ensureCanOverrideRate($user, $itemData['override_reason'] ?? null, "destinations.{$destIndex}.items.{$itemIndex}");
                        $tRateType = $itemData['transporter_rate_type'] ?? 'per_piece';
                        $tRateAmt = $this->rateCalculator->normalizeDecimal((string) ($itemData['transporter_rate_amount'] ?? '0'), 2);
                        $tMin = $this->rateCalculator->normalizeDecimal((string) ($itemData['transporter_minimum_charge'] ?? '0'), 2);
                        $tCost = $this->rateCalculator->computeCharge($qty, $tRateType, $tRateAmt, $tMin);
                        $transporterOverridden = true;
                        $tRateId = null;
                    } else {
                        $tr = $resolved['transporter_rate'];
                        $tRateId = $tr['id'];
                        $tRateType = $tr['rate_type'];
                        $tRateAmt = $tr['rate_amount'];
                        $tMin = $tr['minimum_charge'];
                        $tCost = $tr['calculated_cost'];
                    }

                    $itemProfit = bcsub($vCharge, $tCost, 2);

                    BookingItem::create([
                        'booking_id' => $booking->id,
                        'booking_destination_id' => $destination->id,
                        'product_id' => $product->id,
                        'unit_id' => $unitId,
                        'description' => $itemData['description'] ?? null,
                        'quantity' => $qty,
                        'vendor_rate_id' => $vRateId,
                        'transporter_rate_id' => $tRateId,
                        'vendor_rate_type' => $vRateType,
                        'vendor_rate_amount' => $vRateAmt,
                        'vendor_minimum_charge' => $vMin,
                        'vendor_charge' => $vCharge,
                        'transporter_rate_type' => $tRateType,
                        'transporter_rate_amount' => $tRateAmt,
                        'transporter_minimum_charge' => $tMin,
                        'transporter_cost' => $tCost,
                        'is_vendor_rate_overridden' => $vendorOverridden,
                        'is_transporter_rate_overridden' => $transporterOverridden,
                        'override_reason' => ($vendorOverridden || $transporterOverridden) ? ($itemData['override_reason'] ?? 'Manual override') : null,
                        'overridden_by' => ($vendorOverridden || $transporterOverridden) ? $user?->id : null,
                        'item_profit' => $itemProfit,
                    ]);

                    $totalQuantity = bcadd($totalQuantity, $qty, 3);
                    $destVendorSubtotal = bcadd($destVendorSubtotal, $vCharge, 2);
                    $destTransporterSubtotal = bcadd($destTransporterSubtotal, $tCost, 2);
                }

                $destination->update([
                    'vendor_charge_subtotal' => $destVendorSubtotal,
                    'transporter_cost_subtotal' => $destTransporterSubtotal,
                ]);

                $subtotalVendor = bcadd($subtotalVendor, $destVendorSubtotal, 2);
                $estimatedTransporter = bcadd($estimatedTransporter, $destTransporterSubtotal, 2);
            }

            if (! empty($data['charges'])) {
                foreach ($data['charges'] as $charge) {
                    $amt = $this->rateCalculator->normalizeDecimal((string) ($charge['amount'] ?? '0'), 2);
                    if (bccomp($amt, '0.00', 2) > 0) {
                        BookingCharge::create([
                            'booking_id' => $booking->id,
                            'booking_destination_id' => $charge['booking_destination_id'] ?? null,
                            'charge_type' => $charge['charge_type'] ?? 'other',
                            'description' => $charge['description'] ?? null,
                            'amount' => $amt,
                            'is_taxable' => (bool) ($charge['is_taxable'] ?? false),
                        ]);
                        $extraChargesTotal = bcadd($extraChargesTotal, $amt, 2);
                    }
                }
            }

            $taxableBase = bcadd($subtotalVendor, $extraChargesTotal, 2);
            $taxAmount = '0.00';
            if ((string) Setting::getValue('gst_enabled', '0') === '1') {
                $gstRate = (string) Setting::getValue('gst_rate', '0');
                if (bccomp($gstRate, '0', 2) > 0) {
                    $taxAmount = bcdiv(bcmul($taxableBase, $gstRate, 4), '100', 2);
                }
            }

            $totalVendorAmount = bcadd($taxableBase, $taxAmount, 2);

            $booking->update([
                'total_quantity' => $totalQuantity,
                'subtotal_vendor_charges' => $subtotalVendor,
                'extra_charges' => $extraChargesTotal,
                'tax_amount' => $taxAmount,
                'total_vendor_amount' => $totalVendorAmount,
                'estimated_transporter_cost' => $estimatedTransporter,
                'balance_amount' => $totalVendorAmount,
            ]);

            if (! $isDraft) {
                // Post Vendor Ledger debit for booking charge
                $this->ledgerService->postVendorEntry(
                    $vendor->id,
                    $bookingDate,
                    'booking',
                    $booking->id,
                    $booking->booking_number,
                    "Booking {$booking->booking_number} transportation charges",
                    $totalVendorAmount,
                    '0.00',
                    $user?->id
                );

                // Create initial Booking Receipt record
                $receiptNo = SequenceService::next('receipts', 'receipt_number', 'RCP-', 4);
                Receipt::create([
                    'receipt_number' => $receiptNo,
                    'receipt_type' => 'booking_receipt',
                    'booking_id' => $booking->id,
                    'vendor_id' => $vendor->id,
                    'issued_by' => $user?->id ?? $booking->booking_staff_id,
                    'issued_at' => now(),
                    'share_token' => $booking->share_token,
                    'metadata' => [
                        'booking_number' => $booking->booking_number,
                        'total_vendor_amount' => $totalVendorAmount,
                    ],
                ]);

                // Record initial payment if provided during booking creation
                if (! empty($data['initial_payment_amount']) && bccomp((string) $data['initial_payment_amount'], '0.00', 2) > 0) {
                    app(PaymentService::class)->recordPayment([
                        'vendor_id' => $vendor->id,
                        'booking_id' => $booking->id,
                        'transaction_type' => 'collection',
                        'amount' => $data['initial_payment_amount'],
                        'payment_date' => $bookingDate,
                        'payment_mode' => $data['initial_payment_mode'] ?? 'cash',
                        'transaction_reference' => $data['initial_payment_reference'] ?? null,
                        'notes' => 'Initial payment at booking',
                    ], $user);
                }
            }

            AuditService::log(
                $isDraft ? 'booking_draft_saved' : 'booking_created',
                $booking,
                null,
                $booking->fresh()->toArray(),
                ($isDraft ? 'Saved draft booking ' : 'Created booking ')."{$booking->booking_number} for vendor {$vendor->vendor_name}",
                $user?->id
            );

            return $booking->fresh(['vendor', 'pickupCity', 'destinations.destinationCity', 'items.product', 'items.unit', 'receipts']);
            } finally {
                \App\Support\TenantContext::setCompanyId($prevTenant);
            }
        });
    }

    public function confirmDraft(Booking $booking, ?User $actor = null): Booking
    {
        $user = $actor ?? Auth::user();

        return DB::transaction(function () use ($booking, $user) {
            $companyId = \App\Support\TenantContext::id() ?? $user?->company_id ?? $booking->company_id;
            $prevTenant = \App\Support\TenantContext::id();
            if ($companyId && $prevTenant === null) {
                \App\Support\TenantContext::setCompanyId($companyId);
            }

            try {
                $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
                if (! $locked->is_draft) {
                    return $locked;
                }

                $locked->update([
                    'is_draft' => false,
                    'status' => 'received',
                ]);

                $this->ledgerService->postVendorEntry(
                    $locked->vendor_id,
                    $locked->booking_date->toDateString(),
                    'booking',
                    $locked->id,
                    $locked->booking_number,
                    "Booking {$locked->booking_number} transportation charges",
                    (string) $locked->total_vendor_amount,
                    '0.00',
                    $user?->id
                );

                Receipt::create([
                    'company_id' => $companyId,
                    'receipt_number' => SequenceService::next('receipts', 'receipt_number', 'RCP-', 4),
                    'receipt_type' => 'booking_receipt',
                    'booking_id' => $locked->id,
                    'vendor_id' => $locked->vendor_id,
                    'issued_by' => $user?->id ?? $locked->booking_staff_id,
                    'issued_at' => now(),
                    'share_token' => $locked->share_token ?? Str::random(40),
                    'metadata' => [
                        'booking_number' => $locked->booking_number,
                        'total_vendor_amount' => $locked->total_vendor_amount,
                    ],
                ]);

                AuditService::log('booking_draft_confirmed', $locked, ['is_draft' => true], ['is_draft' => false], "Confirmed draft booking {$locked->booking_number}", $user?->id);

                return $locked->fresh();
            } finally {
                \App\Support\TenantContext::setCompanyId($prevTenant);
            }
        });
    }

    /**
     * Cancel a booking safely with audit trail and ledger reversal.
     */
    public function cancelBooking(Booking $booking, string $reason, ?User $actor = null): Booking
    {
        $user = $actor ?? Auth::user();

        return DB::transaction(function () use ($booking, $reason, $user) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Booking is already cancelled.',
                ]);
            }

            $activeDispatches = $locked->dispatches()->where('status', '!=', 'cancelled')->exists();
            if ($activeDispatches) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot cancel booking while active dispatches exist. Cancel dispatches first.',
                ]);
            }

            $old = $locked->toArray();

            $locked->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $user?->id,
                'balance_amount' => '0.00',
            ]);

            $locked->destinations()->update(['status' => 'cancelled']);

            // Reverse booking charge in Vendor Ledger via Credit adjustment
            if (bccomp((string) $locked->total_vendor_amount, '0.00', 2) > 0) {
                $this->ledgerService->postVendorEntry(
                    $locked->vendor_id,
                    now()->toDateString(),
                    'cancellation',
                    $locked->id,
                    $locked->booking_number,
                    "Cancellation reversal for Booking {$locked->booking_number}: {$reason}",
                    '0.00',
                    (string) $locked->total_vendor_amount,
                    $user?->id
                );
            }

            // If vendor had already paid towards this booking, record refund if requested or keep credit in ledger
            if (bccomp((string) $locked->paid_amount, (string) $locked->refunded_amount, 2) > 0) {
                // Note: the credit from reversal + credit from payment leaves vendor with credit balance in ledger,
                // which can be refunded via PaymentService(transaction_type: 'refund') or adjusted to future bookings.
            }

            AuditService::log(
                'booking_cancelled',
                $locked,
                $old,
                $locked->fresh()->toArray(),
                "Cancelled booking {$locked->booking_number}: {$reason}",
                $user?->id
            );

            return $locked->fresh();
        });
    }

    private function ensureCanOverrideRate(?User $user, ?string $reason, string $fieldPrefix): void
    {
        if (! $user || (! $user->hasPermission('bookings.override_rate') && ! $user->hasRole(['super_admin', 'admin', 'manager']))) {
            throw ValidationException::withMessages([
                "{$fieldPrefix}.override_reason" => 'You are not authorized to manually set or override route rates.',
            ]);
        }

        if (empty(trim((string) $reason))) {
            throw ValidationException::withMessages([
                "{$fieldPrefix}.override_reason" => 'An override reason is required when rate is missing or manually overridden.',
            ]);
        }
    }
}
