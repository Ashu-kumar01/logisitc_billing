<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\LedgerEntry;
use App\Models\Setting;
use App\Models\Vendor;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;

class VendorStatementService
{
    public function buildData(Vendor $vendor, ?string $fromDate = null, ?string $toDate = null): array
    {
        $vendor->load(['city', 'state']);

        $bookings = Booking::with([
            'pickupCity',
            'destinations.destinationCity',
            'destinations.items.product',
            'destinations.items.unit',
        ])
            ->where('vendor_id', $vendor->id)
            ->when($fromDate, fn ($q) => $q->whereDate('booking_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('booking_date', '<=', $toDate))
            ->orderBy('booking_date')
            ->orderBy('id')
            ->get();

        $payments = BookingPayment::with('booking')
            ->where('vendor_id', $vendor->id)
            ->where('status', 'completed')
            ->when($fromDate, fn ($q) => $q->whereDate('payment_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('payment_date', '<=', $toDate))
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $ledgerEntries = LedgerEntry::where('account_type', 'vendor')
            ->where('account_id', $vendor->id)
            ->when($fromDate, fn ($q) => $q->whereDate('entry_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('entry_date', '<=', $toDate))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        // Opening balance before from_date
        $openingBalance = $vendor->opening_balance_type === 'credit'
            ? bcmul((string) $vendor->opening_balance, '-1', 2)
            : bcadd((string) $vendor->opening_balance, '0', 2);

        if ($fromDate) {
            $priorDebit = (string) LedgerEntry::where('account_type', 'vendor')
                ->where('account_id', $vendor->id)
                ->whereDate('entry_date', '<', $fromDate)
                ->sum('debit');
            $priorCredit = (string) LedgerEntry::where('account_type', 'vendor')
                ->where('account_id', $vendor->id)
                ->whereDate('entry_date', '<', $fromDate)
                ->sum('credit');
            $hasPrior = LedgerEntry::where('account_type', 'vendor')
                ->where('account_id', $vendor->id)
                ->whereDate('entry_date', '<', $fromDate)
                ->exists();

            if ($hasPrior) {
                $openingBalance = bcsub($priorDebit, $priorCredit, 2);
            }
        }

        $activeBookings = $bookings->where('status', '!=', 'cancelled');
        $totalBilled = '0.00';
        $totalBookingBalance = '0.00';
        foreach ($activeBookings as $bk) {
            $totalBilled = bcadd($totalBilled, (string) $bk->total_vendor_amount, 2);
            $totalBookingBalance = bcadd($totalBookingBalance, (string) $bk->balance_amount, 2);
        }

        $totalCollected = '0.00';
        $totalRefunded = '0.00';
        foreach ($payments as $p) {
            if ($p->transaction_type === 'refund') {
                $totalRefunded = bcadd($totalRefunded, (string) $p->amount, 2);
            } else {
                $totalCollected = bcadd($totalCollected, (string) $p->amount, 2);
            }
        }

        $periodDebit = bcadd((string) $ledgerEntries->sum('debit'), '0', 2);
        $periodCredit = bcadd((string) $ledgerEntries->sum('credit'), '0', 2);
        $closingBalance = $ledgerEntries->isNotEmpty()
            ? bcadd((string) $ledgerEntries->last()->balance_after, '0', 2)
            : $openingBalance;

        $company = [
            'company_name' => Setting::getValue('company_name', 'Logistics & Transport ERP'),
            'company_address' => Setting::getValue('company_address', ''),
            'company_phone' => Setting::getValue('company_phone', ''),
            'company_email' => Setting::getValue('company_email', ''),
            'company_gstin' => Setting::getValue('company_gstin', ''),
        ];

        return [
            'vendor' => $vendor,
            'company' => $company,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'bookings' => $bookings,
            'payments' => $payments,
            'ledgerEntries' => $ledgerEntries,
            'summary' => [
                'opening_balance' => $openingBalance,
                'booking_count' => $activeBookings->count(),
                'cancelled_count' => $bookings->where('status', 'cancelled')->count(),
                'total_billed' => $totalBilled,
                'total_collected' => $totalCollected,
                'total_refunded' => $totalRefunded,
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing_balance' => $closingBalance,
                'overall_outstanding' => $vendor->outstanding_balance,
            ],
        ];
    }

    public function generatePdf(Vendor $vendor, ?string $fromDate = null, ?string $toDate = null): DomPdfInstance
    {
        $data = $this->buildData($vendor, $fromDate, $toDate);

        return Pdf::loadView('vendors.statement_pdf', $data)->setPaper('a4', 'portrait');
    }
}
