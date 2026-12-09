<?php

namespace App\Services;

use App\Models\TransporterExpense;
use App\Models\TransporterPayment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransporterPaymentService
{
    public function __construct(private readonly LedgerService $ledgerService) {}

    public function recordPayment(array $data, ?User $actor = null): TransporterPayment
    {
        $user = $actor ?? Auth::user();

        if (! empty($data['idempotency_key'])) {
            $dup = TransporterPayment::where('idempotency_key', $data['idempotency_key'])->first();
            if ($dup) {
                throw ValidationException::withMessages([
                    'idempotency_key' => "Duplicate transporter payment prevented. Voucher {$dup->voucher_number} already exists.",
                ]);
            }
        }

        return DB::transaction(function () use ($data, $user) {
            $transporter = \App\Models\Transporter::findOrFail($data['transporter_id']);
            $companyId = \App\Support\TenantContext::id() ?? $user?->company_id ?? $transporter->company_id;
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

            $expense = null;
            if (! empty($data['transporter_expense_id'])) {
                $expense = TransporterExpense::where('id', $data['transporter_expense_id'])->lockForUpdate()->firstOrFail();
                if ((int) $expense->transporter_id !== (int) $data['transporter_id']) {
                    throw ValidationException::withMessages([
                        'transporter_expense_id' => 'Selected expense does not belong to the chosen transporter.',
                    ]);
                }

                if (bccomp($amount, (string) $expense->balance_amount, 2) > 0) {
                    throw ValidationException::withMessages([
                        'amount' => "Payment amount exceeds pending expense balance (₹{$expense->balance_amount}).",
                    ]);
                }
            }

            if (! empty($data['transaction_reference'])) {
                $refDup = TransporterPayment::where('transporter_id', $data['transporter_id'])
                    ->where('transaction_reference', $data['transaction_reference'])
                    ->where('amount', $amount)
                    ->whereDate('payment_date', $data['payment_date'])
                    ->exists();
                if ($refDup) {
                    throw ValidationException::withMessages([
                        'transaction_reference' => 'A transporter payment with this exact reference, amount, and date already exists.',
                    ]);
                }
            }

            $voucherNumber = SequenceService::next('transporter_payments', 'voucher_number', 'TPV-', 4);

            $payment = TransporterPayment::create([
                'company_id' => $companyId,
                'voucher_number' => $voucherNumber,
                'transporter_id' => $data['transporter_id'],
                'transporter_expense_id' => $expense?->id,
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'payment_mode' => $data['payment_mode'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'paid_by' => $user?->id ?? $data['paid_by'],
                'notes' => $data['notes'] ?? null,
            ]);

            if ($expense) {
                $newPaid = bcadd((string) $expense->paid_amount, $amount, 2);
                $newBalance = bcsub((string) $expense->total_amount, $newPaid, 2);
                $expense->update([
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => bccomp($newBalance, '0.00', 2) <= 0 ? 'paid' : 'partial',
                ]);
            }

            $this->ledgerService->postTransporterEntry(
                (int) $data['transporter_id'],
                $data['payment_date'],
                'transporter_payment',
                $payment->id,
                $payment->voucher_number,
                'Payment made to transporter'.($expense ? " (Dispatch {$expense->dispatch->dispatch_number})" : ' (On Account)')." via {$data['payment_mode']}",
                $amount,
                '0.00',
                $user?->id
            );

            AuditService::log(
                'transporter_payment_recorded',
                $payment,
                null,
                $payment->toArray(),
                "Recorded transporter payment {$payment->voucher_number} of ₹{$amount}",
                $user?->id
            );

            return $payment->fresh(['transporter', 'transporterExpense.dispatch']);
            } finally {
                \App\Support\TenantContext::setCompanyId($prevTenant);
            }
        });
    }
}
