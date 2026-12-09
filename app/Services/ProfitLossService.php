<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Expense;
use App\Models\TransporterExpense;
use App\Models\TransporterPayment;
use Illuminate\Support\Collection;

class ProfitLossService
{
    /**
     * Compute overall financial summary (Accrual + Cash flow separated clearly).
     */
    public function summary(?string $fromDate = null, ?string $toDate = null, ?int $vendorId = null): array
    {
        $bookingsQuery = Booking::query()->where('is_draft', false)->where('status', '!=', 'cancelled');
        $expensesQuery = Expense::query();
        $collectionsQuery = BookingPayment::query()->where('status', 'completed')->whereIn('transaction_type', ['collection', 'advance']);
        $refundsQuery = BookingPayment::query()->where('status', 'completed')->where('transaction_type', 'refund');
        $transporterPaymentsQuery = TransporterPayment::query();

        if ($fromDate) {
            $bookingsQuery->whereDate('booking_date', '>=', $fromDate);
            $expensesQuery->whereDate('expense_date', '>=', $fromDate);
            $collectionsQuery->whereDate('payment_date', '>=', $fromDate);
            $refundsQuery->whereDate('payment_date', '>=', $fromDate);
            $transporterPaymentsQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate) {
            $bookingsQuery->whereDate('booking_date', '<=', $toDate);
            $expensesQuery->whereDate('expense_date', '<=', $toDate);
            $collectionsQuery->whereDate('payment_date', '<=', $toDate);
            $refundsQuery->whereDate('payment_date', '<=', $toDate);
            $transporterPaymentsQuery->whereDate('payment_date', '<=', $toDate);
        }
        if ($vendorId) {
            $bookingsQuery->where('vendor_id', $vendorId);
            $collectionsQuery->where('vendor_id', $vendorId);
            $refundsQuery->where('vendor_id', $vendorId);
            $expensesQuery->whereHas('booking', fn ($q) => $q->where('vendor_id', $vendorId));
        }

        $bookings = $bookingsQuery->get();

        $bookedRevenue = '0.00';
        $transportationCost = '0.00';
        foreach ($bookings as $b) {
            $rev = bcadd((string) $b->subtotal_vendor_charges, (string) $b->extra_charges, 2);
            $bookedRevenue = bcadd($bookedRevenue, $rev, 2);
            $transportationCost = bcadd($transportationCost, $b->effective_transporter_cost, 2);
        }

        $operationalExpenses = bcadd((string) $expensesQuery->sum('amount'), '0', 2);
        $grossProfit = bcsub($bookedRevenue, $transportationCost, 2);
        $netProfit = bcsub($grossProfit, $operationalExpenses, 2);

        $cashCollected = bcadd((string) $collectionsQuery->sum('amount'), '0', 2);
        $cashRefunded = bcadd((string) $refundsQuery->sum('amount'), '0', 2);
        $netCashCollected = bcsub($cashCollected, $cashRefunded, 2);
        $transporterPaid = bcadd((string) $transporterPaymentsQuery->sum('amount'), '0', 2);

        $outstandingReceivable = bcadd((string) Booking::where('is_draft', false)->where('status', '!=', 'cancelled')->sum('balance_amount'), '0', 2);
        $outstandingPayable = bcadd((string) TransporterExpense::where('status', '!=', 'cancelled')->sum('balance_amount'), '0', 2);

        return [
            'booked_revenue' => $bookedRevenue,
            'transportation_cost' => $transportationCost,
            'operational_expenses' => $operationalExpenses,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'cash_collected' => $netCashCollected,
            'transporter_paid' => $transporterPaid,
            'outstanding_receivable' => $outstandingReceivable,
            'outstanding_payable' => $outstandingPayable,
            'booking_count' => $bookings->count(),
        ];
    }

    public function bookingBreakdown(?string $fromDate = null, ?string $toDate = null, ?int $vendorId = null): Collection
    {
        $query = Booking::with(['vendor', 'pickupCity', 'destinations.destinationCity'])
            ->where('is_draft', false)
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('booking_date')
            ->orderByDesc('id');

        if ($fromDate) {
            $query->whereDate('booking_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('booking_date', '<=', $toDate);
        }
        if ($vendorId) {
            $query->where('vendor_id', $vendorId);
        }

        return $query->get()->map(function (Booking $b) {
            $rev = bcadd((string) $b->subtotal_vendor_charges, (string) $b->extra_charges, 2);
            $cost = $b->effective_transporter_cost;
            $exp = bcadd((string) $b->allocated_expenses, '0', 2);
            $gross = bcsub($rev, $cost, 2);
            $net = bcsub($gross, $exp, 2);

            return [
                'booking' => $b,
                'revenue' => $rev,
                'transporter_cost' => $cost,
                'expenses' => $exp,
                'gross_profit' => $gross,
                'net_profit' => $net,
            ];
        });
    }
}
