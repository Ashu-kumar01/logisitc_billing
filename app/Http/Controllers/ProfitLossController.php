<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDestination;
use App\Models\BookingItem;
use App\Models\Dispatch;
use App\Models\Vendor;
use App\Services\ProfitLossService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfitLossController extends Controller
{
    public function __construct(private readonly ProfitLossService $profitLossService) {}

    public function index(Request $request): View
    {
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $vendorId = $request->query('vendor_id') ? (int) $request->query('vendor_id') : null;

        $summary = $this->profitLossService->summary($fromDate, $toDate, $vendorId);
        $bookingProfits = $this->profitLossService->bookingBreakdown($fromDate, $toDate, $vendorId);

        // Route-wise profit
        $routeProfits = BookingDestination::query()
            ->join('bookings', 'bookings.id', '=', 'booking_destinations.booking_id')
            ->join('cities as orig', 'orig.id', '=', 'bookings.pickup_city_id')
            ->join('cities as dest', 'dest.id', '=', 'booking_destinations.destination_city_id')
            ->where('bookings.status', '!=', 'cancelled')
            ->when($fromDate, fn ($q) => $q->whereDate('bookings.booking_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('bookings.booking_date', '<=', $toDate))
            ->when($vendorId, fn ($q) => $q->where('bookings.vendor_id', $vendorId))
            ->groupBy('orig.name', 'dest.name')
            ->select(
                'orig.name as origin_city',
                'dest.name as destination_city',
                DB::raw('COUNT(DISTINCT bookings.id) as bookings_count'),
                DB::raw('SUM(booking_destinations.vendor_charge_subtotal) as vendor_revenue'),
                DB::raw('SUM(booking_destinations.transporter_cost_subtotal) as transporter_cost'),
                DB::raw('SUM(booking_destinations.vendor_charge_subtotal - booking_destinations.transporter_cost_subtotal) as gross_profit')
            )
            ->orderByDesc('gross_profit')
            ->get();

        // Product-wise profit
        $productProfits = BookingItem::query()
            ->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
            ->join('products', 'products.id', '=', 'booking_items.product_id')
            ->where('bookings.status', '!=', 'cancelled')
            ->when($fromDate, fn ($q) => $q->whereDate('bookings.booking_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('bookings.booking_date', '<=', $toDate))
            ->groupBy('products.id', 'products.product_name')
            ->select(
                'products.product_name',
                DB::raw('SUM(booking_items.quantity) as total_qty'),
                DB::raw('SUM(booking_items.vendor_charge) as vendor_revenue'),
                DB::raw('SUM(booking_items.transporter_cost) as transporter_cost'),
                DB::raw('SUM(booking_items.item_profit) as gross_profit')
            )
            ->orderByDesc('gross_profit')
            ->get();

        // Transporter-wise summary
        $transporterSummary = Dispatch::query()
            ->join('transporters', 'transporters.id', '=', 'dispatches.transporter_id')
            ->where('dispatches.status', '!=', 'cancelled')
            ->when($fromDate, fn ($q) => $q->whereDate('dispatches.dispatch_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('dispatches.dispatch_date', '<=', $toDate))
            ->groupBy('transporters.id', 'transporters.transporter_name')
            ->select(
                'transporters.transporter_name',
                DB::raw('COUNT(dispatches.id) as dispatch_count'),
                DB::raw('SUM(dispatches.actual_transport_cost) as total_cost')
            )
            ->orderByDesc('total_cost')
            ->get();

        // Monthly profit trend
        $monthlyTrend = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->when($fromDate, fn ($q) => $q->whereDate('booking_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('booking_date', '<=', $toDate))
            ->get()
            ->groupBy(fn ($b) => $b->booking_date->format('Y-m'))
            ->map(function ($group, $month) {
                $rev = $group->sum(fn ($b) => (float) $b->subtotal_vendor_charges + (float) $b->extra_charges);
                $cost = $group->sum(fn ($b) => (float) $b->effective_transporter_cost);
                $exp = $group->sum(fn ($b) => (float) $b->allocated_expenses);

                return [
                    'period' => $month,
                    'bookings' => $group->count(),
                    'revenue' => $rev,
                    'cost' => $cost,
                    'expenses' => $exp,
                    'gross_profit' => $rev - $cost,
                    'net_profit' => $rev - $cost - $exp,
                ];
            })
            ->sortKeysDesc();

        return view('profit_loss.index', [
            'summary' => $summary,
            'bookingProfits' => $bookingProfits,
            'routeProfits' => $routeProfits,
            'productProfits' => $productProfits,
            'transporterSummary' => $transporterSummary,
            'monthlyTrend' => $monthlyTrend,
            'vendors' => Vendor::orderBy('vendor_name')->get(),
        ]);
    }
}
