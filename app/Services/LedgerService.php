<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\Transporter;
use App\Models\Vendor;
use Illuminate\Support\Facades\Auth;

class LedgerService
{
    /**
     * Post a vendor ledger entry.
     * Vendor Ledger sign convention:
     *   Debit = increases receivable (Booking charges, Refunds paid back to vendor)
     *   Credit = decreases receivable (Collections, Advances, Cancellations/Adjustments)
     *   Balance = Debit - Credit (positive means vendor owes company)
     */
    public function postVendorEntry(
        int $vendorId,
        string $entryDate,
        string $referenceType,
        ?int $referenceId,
        ?string $voucherNumber,
        string $particulars,
        string $debit = '0.00',
        string $credit = '0.00',
        ?int $userId = null
    ): LedgerEntry {
        $this->ensureVendorOpeningEntry($vendorId, $userId);

        $lastBalance = (string) (LedgerEntry::where('account_type', 'vendor')
            ->where('account_id', $vendorId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('balance_after') ?? '0.00');

        $newBalance = bcsub(bcadd($lastBalance, $debit, 2), $credit, 2);

        return LedgerEntry::create([
            'account_type' => 'vendor',
            'account_id' => $vendorId,
            'entry_date' => $entryDate,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'voucher_number' => $voucherNumber,
            'particulars' => $particulars,
            'debit' => bcadd($debit, '0', 2),
            'credit' => bcadd($credit, '0', 2),
            'balance_after' => $newBalance,
            'created_by' => $userId ?? Auth::id(),
        ]);
    }

    /**
     * Post a transporter ledger entry.
     * Transporter Ledger sign convention:
     *   Credit = increases payable liability (Dispatch/Transporter Expense)
     *   Debit = decreases payable liability (Payments made to transporter, Adjustments)
     *   Balance = Credit - Debit (positive means company owes transporter)
     */
    public function postTransporterEntry(
        int $transporterId,
        string $entryDate,
        string $referenceType,
        ?int $referenceId,
        ?string $voucherNumber,
        string $particulars,
        string $debit = '0.00',
        string $credit = '0.00',
        ?int $userId = null
    ): LedgerEntry {
        $this->ensureTransporterOpeningEntry($transporterId, $userId);

        $lastBalance = (string) (LedgerEntry::where('account_type', 'transporter')
            ->where('account_id', $transporterId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('balance_after') ?? '0.00');

        $newBalance = bcsub(bcadd($lastBalance, $credit, 2), $debit, 2);

        return LedgerEntry::create([
            'account_type' => 'transporter',
            'account_id' => $transporterId,
            'entry_date' => $entryDate,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'voucher_number' => $voucherNumber,
            'particulars' => $particulars,
            'debit' => bcadd($debit, '0', 2),
            'credit' => bcadd($credit, '0', 2),
            'balance_after' => $newBalance,
            'created_by' => $userId ?? Auth::id(),
        ]);
    }

    public function ensureVendorOpeningEntry(int $vendorId, ?int $userId = null): void
    {
        $exists = LedgerEntry::where('account_type', 'vendor')
            ->where('account_id', $vendorId)
            ->exists();

        if ($exists) {
            return;
        }

        $vendor = Vendor::find($vendorId);
        if (! $vendor || bccomp((string) $vendor->opening_balance, '0.00', 2) === 0) {
            return;
        }

        $isDebit = $vendor->opening_balance_type === 'debit';
        $amount = bcadd((string) $vendor->opening_balance, '0', 2);

        LedgerEntry::create([
            'account_type' => 'vendor',
            'account_id' => $vendorId,
            'entry_date' => $vendor->created_at?->toDateString() ?? now()->toDateString(),
            'reference_type' => 'opening',
            'reference_id' => $vendorId,
            'voucher_number' => $vendor->vendor_code,
            'particulars' => 'Opening Balance',
            'debit' => $isDebit ? $amount : '0.00',
            'credit' => $isDebit ? '0.00' : $amount,
            'balance_after' => $isDebit ? $amount : bcmul($amount, '-1', 2),
            'created_by' => $userId ?? Auth::id(),
        ]);
    }

    public function ensureTransporterOpeningEntry(int $transporterId, ?int $userId = null): void
    {
        $exists = LedgerEntry::where('account_type', 'transporter')
            ->where('account_id', $transporterId)
            ->exists();

        if ($exists) {
            return;
        }

        $transporter = Transporter::find($transporterId);
        if (! $transporter || bccomp((string) $transporter->opening_balance, '0.00', 2) === 0) {
            return;
        }

        $isCredit = $transporter->opening_balance_type === 'credit';
        $amount = bcadd((string) $transporter->opening_balance, '0', 2);

        LedgerEntry::create([
            'account_type' => 'transporter',
            'account_id' => $transporterId,
            'entry_date' => $transporter->created_at?->toDateString() ?? now()->toDateString(),
            'reference_type' => 'opening',
            'reference_id' => $transporterId,
            'voucher_number' => $transporter->transporter_code,
            'particulars' => 'Opening Balance',
            'debit' => $isCredit ? '0.00' : $amount,
            'credit' => $isCredit ? $amount : '0.00',
            'balance_after' => $isCredit ? $amount : bcmul($amount, '-1', 2),
            'created_by' => $userId ?? Auth::id(),
        ]);
    }
}
