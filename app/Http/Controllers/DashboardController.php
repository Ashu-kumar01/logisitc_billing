<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingDestination;
use App\Models\BookingPayment;
use App\Models\Dispatch;
use App\Models\Product;
use App\Models\SaasNotification;
use App\Models\Vehicle;
use App\Models\Vendor;
use App\Services\ProfitLossService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ProfitLossService $profitLossService) {}

    public function index(): View
    {
        $today = now()->toDateString();
        $pl = $this->profitLossService->summary();

        $monthlyRevenue = bcadd((string) Booking::where('is_draft', false)
            ->where('status', '!=', 'cancelled')
            ->whereMonth('booking_date', now()->month)
            ->whereYear('booking_date', now()->year)
            ->sum(DB::raw('subtotal_vendor_charges + extra_charges')), '0', 2);

        $kpis = [
            'total_bookings' => Booking::where('is_draft', false)->where('status', '!=', 'cancelled')->count(),
            'todays_bookings' => Booking::where('is_draft', false)->where('status', '!=', 'cancelled')->whereDate('booking_date', $today)->count(),
            'pending_bookings' => Booking::where('is_draft', false)->whereIn('status', ['booked', 'received', 'ready_for_dispatch'])->count(),
            'confirmed_bookings' => Booking::where('is_draft', false)->whereIn('status', ['partially_dispatched', 'dispatched', 'in_transit', 'partially_delivered', 'delivered'])->count(),
            'cancelled_bookings' => Booking::where('status', 'cancelled')->count(),
            'total_vendors' => Vendor::active()->count(),
            'total_products' => Product::active()->count(),
            'active_vehicles' => Vehicle::active()->count(),
            'total_quantity' => (float) Booking::where('is_draft', false)->where('status', '!=', 'cancelled')->sum('total_quantity'),
            'pending_dispatches' => Booking::where('is_draft', false)->whereIn('status', ['booked', 'received', 'ready_for_dispatch', 'partially_dispatched'])->count(),
            'in_transit_shipments' => Dispatch::whereIn('status', ['dispatched', 'in_transit'])->count(),
            'completed_deliveries' => Dispatch::where('status', 'delivered')->count(),
            'vendor_collections' => $pl['cash_collected'],
            'transporter_payments' => $pl['transporter_paid'],
            'outstanding_vendors' => $pl['outstanding_receivable'],
            'outstanding_transporters' => $pl['outstanding_payable'],
            'total_revenue' => $pl['booked_revenue'],
            'monthly_revenue' => $monthlyRevenue,
            'total_transport_cost' => $pl['transportation_cost'],
            'operational_expenses' => $pl['operational_expenses'],
            'gross_profit' => $pl['gross_profit'],
            'net_profit' => $pl['net_profit'],
        ];

        $revNum = (float) $kpis['total_revenue'];
        $costNum = (float) $kpis['total_transport_cost'];
        $colNum = (float) $kpis['vendor_collections'];
        $tpPaidNum = (float) $kpis['transporter_payments'];
        $netNum = (float) $kpis['net_profit'];

        $ratios = [
            'gross_margin_pct' => $revNum > 0 ? round(((float) $kpis['gross_profit'] / $revNum) * 100, 1) : 0,
            'net_margin_pct' => $revNum > 0 ? round(($netNum / $revNum) * 100, 1) : 0,
            'collection_pct' => $revNum > 0 ? min(100, round(($colNum / $revNum) * 100, 1)) : 0,
            'transporter_paid_pct' => $costNum > 0 ? min(100, round(($tpPaidNum / $costNum) * 100, 1)) : 0,
        ];

        // 1. Daily Bookings Chart (last 14 days)
        $dailyRows = Booking::where('is_draft', false)
            ->where('status', '!=', 'cancelled')
            ->whereDate('booking_date', '>=', now()->subDays(13)->toDateString())
            ->select(DB::raw('DATE(booking_date) as day'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('cnt', 'day')
            ->toArray();

        $dailyLabels = [];
        $dailyCounts = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $dailyLabels[] = now()->subDays($i)->format('d M');
            $dailyCounts[] = (int) ($dailyRows[$d] ?? 0);
        }

        // 2. Monthly Collection & Monthly Profit Chart (last 6 months)
        $monthlyBookings = Booking::where('is_draft', false)
            ->where('status', '!=', 'cancelled')
            ->whereDate('booking_date', '>=', now()->subMonths(5)->startOfMonth()->toDateString())
            ->get()
            ->groupBy(fn ($b) => $b->booking_date->format('Y-m'));

        $monthlyCollections = BookingPayment::where('status', 'completed')
            ->whereIn('transaction_type', ['collection', 'advance'])
            ->whereDate('payment_date', '>=', now()->subMonths(5)->startOfMonth()->toDateString())
            ->get()
            ->groupBy(fn ($p) => $p->payment_date->format('Y-m'));

        $monthLabels = [];
        $monthCollectionData = [];
        $monthProfitData = [];
        for ($m = 5; $m >= 0; $m--) {
            $dt = now()->subMonths($m);
            $ym = $dt->format('Y-m');
            $monthLabels[] = $dt->format('M Y');

            $colSum = isset($monthlyCollections[$ym]) ? (float) $monthlyCollections[$ym]->sum('amount') : 0.0;
            $monthCollectionData[] = round($colSum, 2);

            $bkGroup = $monthlyBookings->get($ym, collect());
            $rev = $bkGroup->sum(fn ($b) => (float) $b->subtotal_vendor_charges + (float) $b->extra_charges);
            $cost = $bkGroup->sum(fn ($b) => (float) $b->effective_transporter_cost);
            $exp = $bkGroup->sum(fn ($b) => (float) $b->allocated_expenses);
            $monthProfitData[] = round($rev - $cost - $exp, 2);
        }

        // 3. City-wise Dispatch Chart
        $cityDispatchRows = Dispatch::query()
            ->join('booking_destinations', 'booking_destinations.id', '=', 'dispatches.booking_destination_id')
            ->join('cities', 'cities.id', '=', 'booking_destinations.destination_city_id')
            ->where('dispatches.status', '!=', 'cancelled')
            ->groupBy('cities.name')
            ->select('cities.name as city', DB::raw('COUNT(dispatches.id) as cnt'))
            ->orderByDesc('cnt')
            ->take(8)
            ->get();

        // 4. Route-wise Profitability
        $routeProfitability = BookingDestination::query()
            ->join('bookings', 'bookings.id', '=', 'booking_destinations.booking_id')
            ->join('cities as o', 'o.id', '=', 'bookings.pickup_city_id')
            ->join('cities as d', 'd.id', '=', 'booking_destinations.destination_city_id')
            ->where('bookings.is_draft', false)
            ->where('bookings.status', '!=', 'cancelled')
            ->groupBy('o.name', 'd.name')
            ->select(
                'o.name as origin',
                'd.name as destination',
                DB::raw('COUNT(booking_destinations.id) as shipments'),
                DB::raw('SUM(booking_destinations.vendor_charge_subtotal) as revenue'),
                DB::raw('SUM(booking_destinations.transporter_cost_subtotal) as cost'),
                DB::raw('SUM(booking_destinations.vendor_charge_subtotal - booking_destinations.transporter_cost_subtotal) as profit')
            )
            ->orderByDesc('profit')
            ->take(6)
            ->get();

        $recentBookings = Booking::with(['vendor', 'pickupCity', 'destinations.destinationCity'])
            ->latest('id')->take(6)->get();

        $upcomingBookings = Booking::with(['vendor', 'destinations.destinationCity'])
            ->where('is_draft', false)
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->whereNotNull('expected_delivery_date')
            ->orderBy('expected_delivery_date')
            ->take(5)
            ->get();

        $recentPayments = BookingPayment::with(['vendor', 'booking'])
            ->latest('payment_date')->latest('id')->take(6)->get();

        $pendingDeliveries = Dispatch::with(['booking.vendor', 'destination.destinationCity', 'transporter'])
            ->whereIn('status', ['dispatched', 'in_transit', 'partially_delivered'])
            ->latest('dispatch_date')->take(5)->get();

        $recentActivities = AuditLog::with('user')->latest('created_at')->take(6)->get();

        $companyId = TenantContext::id();
        $notifications = $companyId
            ? SaasNotification::where('company_id', $companyId)->latest('id')->take(8)->get()
            : collect();

        return view('dashboard', [
            'kpis' => $kpis,
            'ratios' => $ratios,
            'charts' => [
                'dailyLabels' => $dailyLabels,
                'dailyCounts' => $dailyCounts,
                'monthLabels' => $monthLabels,
                'monthCollectionData' => $monthCollectionData,
                'monthProfitData' => $monthProfitData,
                'cityLabels' => $cityDispatchRows->pluck('city')->values(),
                'cityCounts' => $cityDispatchRows->pluck('cnt')->values(),
            ],
            'routeProfitability' => $routeProfitability,
            'recentBookings' => $recentBookings,
            'upcomingBookings' => $upcomingBookings,
            'recentPayments' => $recentPayments,
            'pendingDeliveries' => $pendingDeliveries,
            'recentActivities' => $recentActivities,
            'notifications' => $notifications,
        ]);
    }
}
