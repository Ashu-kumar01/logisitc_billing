<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private readonly LedgerService $ledgerService) {}

    public function recordPayment(array $data, ?User $actor = null): BookingPayment
    {
        $user = $actor ?? Auth::user();

        if (! empty($data['idempotency_key'])) {
            $dup = BookingPayment::where('idempotency_key', $data['idempotency_key'])->first();
            if ($dup) {
                throw ValidationException::withMessages([
                    'idempotency_key' => "Duplicate payment prevented. Receipt {$dup->receipt_number} already exists.",
                ]);
            }
        }

        return DB::transaction(function () use ($data, $user) {
            $vendor = \App\Models\Vendor::findOrFail($data['vendor_id']);
            $companyId = \App\Support\TenantContext::id() ?? $user?->company_id ?? $vendor->company_id;
            $prevTenant = \App\Support\TenantContext::id();
            if ($companyId && $prevTenant === null) {
                \App\Support\TenantContext::setCompanyId($companyId);
            }

            try {
            $amount = bcadd((string) $data['amount'], '0', 2);
            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            $type = $data['transaction_type'] ?? 'collection';
            $booking = null;
            if (! empty($data['booking_id'])) {
                $booking = Booking::where('id', $data['booking_id'])->lockForUpdate()->firstOrFail();

                if ($booking->status === 'cancelled' && $type === 'collection') {
                    throw ValidationException::withMessages([
                        'booking_id' => 'Cannot collect payment against a cancelled booking.',
                    ]);
                }

                if ($type === 'refund') {
                    $maxRefundable = bcsub((string) $booking->paid_amount, (string) $booking->refunded_amount, 2);
                    if (bccomp($amount, $maxRefundable, 2) > 0) {
                        throw ValidationException::withMessages([
                            'amount' => "Refund amount cannot exceed net paid amount (₹{$maxRefundable}).",
                        ]);
                    }
                }
            }

            // Duplicate guard within same request context: exact same reference + booking + amount + date
            if (! empty($data['transaction_reference'])) {
                $refDup = BookingPayment::where('vendor_id', $data['vendor_id'])
                    ->where('transaction_reference', $data['transaction_reference'])
                    ->where('amount', $amount)
                    ->whereDate('payment_date', $data['payment_date'])
                    ->where('status', 'completed')
                    ->exists();
                if ($refDup) {
                    throw ValidationException::withMessages([
                        'transaction_reference' => 'A payment with this exact reference, amount, and date already exists.',
                    ]);
                }
            }

            $prefix = $type === 'refund' ? 'RFN-' : 'PAY-';
            $receiptNumber = SequenceService::next('booking_payments', 'receipt_number', $prefix, 4);

            $payment = BookingPayment::create([
                'company_id' => $companyId,
                'receipt_number' => $receiptNumber,
                'vendor_id' => $data['vendor_id'],
                'booking_id' => $booking?->id,
                'transaction_type' => $type,
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'payment_mode' => $data['payment_mode'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'received_by' => $user?->id ?? $data['received_by'],
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
            ]);

            if ($booking) {
                if (in_array($type, ['collection', 'advance', 'adjustment'], true)) {
                    $newPaid = bcadd((string) $booking->paid_amount, $amount, 2);
                    $netPaid = bcsub($newPaid, (string) $booking->refunded_amount, 2);
                    $balance = $booking->status === 'cancelled'
                        ? '0.00'
                        : bcsub((string) $booking->total_vendor_amount, $netPaid, 2);

                    $booking->update([
                        'paid_amount' => $newPaid,
                        'balance_amount' => $balance,
                    ]);
                } elseif ($type === 'refund') {
                    $newRefunded = bcadd((string) $booking->refunded_amount, $amount, 2);
                    $netPaid = bcsub((string) $booking->paid_amount, $newRefunded, 2);
                    $balance = $booking->status === 'cancelled'
                        ? '0.00'
                        : bcsub((string) $booking->total_vendor_amount, $netPaid, 2);

                    $booking->update([
                        'refunded_amount' => $newRefunded,
                        'balance_amount' => $balance,
                    ]);
                }
            }

            // Post to Vendor Ledger: collection/advance = Credit, refund = Debit
            $isRefund = $type === 'refund';
            $this->ledgerService->postVendorEntry(
                (int) $data['vendor_id'],
                $data['payment_date'],
                $isRefund ? 'refund' : 'booking_payment',
                $payment->id,
                $payment->receipt_number,
                ($isRefund ? 'Refund issued' : 'Payment received').($booking ? " for {$booking->booking_number}" : ' (On Account)')." via {$data['payment_mode']}",
                $isRefund ? $amount : '0.00',
                $isRefund ? '0.00' : $amount,
                $user?->id
            );

            Receipt::create([
                'company_id' => $companyId,
                'receipt_number' => $payment->receipt_number,
                'receipt_type' => 'payment_receipt',
                'booking_id' => $booking?->id,
                'booking_payment_id' => $payment->id,
                'vendor_id' => $data['vendor_id'],
                'issued_by' => $user?->id ?? $payment->received_by,
                'issued_at' => now(),
                'share_token' => Str::random(40),
                'metadata' => [
                    'transaction_type' => $type,
                    'amount' => $amount,
                    'payment_mode' => $data['payment_mode'],
                ],
            ]);

            AuditService::log(
                $isRefund ? 'vendor_refund_recorded' : 'vendor_payment_recorded',
                $payment,
                null,
                $payment->toArray(),
                "Recorded {$type} {$payment->receipt_number} of ₹{$amount}",
                $user?->id
            );

            return $payment->fresh(['vendor', 'booking', 'receipt']);
            } finally {
                \App\Support\TenantContext::setCompanyId($prevTenant);
            }
        });
    }
}
