<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDestination;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\City;
use App\Models\Delivery;
use App\Models\Dispatch;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transporter;
use App\Models\TransporterPayment;
use App\Models\Vendor;
use App\Services\ProfitLossService;
use App\Services\VendorStatementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ReportController extends Controller
{
    public const REPORT_TYPES = [
        'booking' => 'Booking Report',
        'vendor' => 'Vendor Report',
        'product' => 'Product Report',
        'city' => 'City-wise Report',
        'route' => 'Route-wise Report',
        'dispatch' => 'Dispatch Report',
        'delivery' => 'Delivery Report',
        'vendor_collection' => 'Vendor Collection Report',
        'transporter_payment' => 'Transporter Payment Report',
        'expense' => 'Expense Report',
        'profit_loss' => 'Profit & Loss Report',
        'outstanding' => 'Outstanding Report',
        'cancelled_booking' => 'Cancelled Booking Report',
    ];

    public function __construct(private readonly ProfitLossService $profitLossService) {}

    public function index(Request $request): View
    {
        $type = $request->query('report_type', 'booking');
        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'booking';
        }

        $report = $this->buildReportData($type, $request);

        return view('reports.index', [
            'reportTypes' => self::REPORT_TYPES,
            'activeType' => $type,
            'reportTitle' => self::REPORT_TYPES[$type],
            'columns' => $report['columns'],
            'rows' => $report['rows'],
            'summary' => $report['summary'] ?? [],
            'vendors' => Vendor::orderBy('vendor_name')->get(),
            'transporters' => Transporter::orderBy('transporter_name')->get(),
            'products' => Product::orderBy('product_name')->get(),
            'cities' => City::orderBy('name')->get(),
        ]);
    }

    public function exportPdf(Request $request, VendorStatementService $statementService)
    {
        $type = $request->query('report_type', 'booking');
        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'booking';
        }

        if ($type === 'vendor' && ($vendorId = $request->query('vendor_id'))) {
            $vendor = Vendor::findOrFail($vendorId);
            $pdf = $statementService->generatePdf($vendor, $request->query('from_date'), $request->query('to_date'));
            $fileName = "{$vendor->vendor_code}-statement.pdf";

            return $request->boolean('stream') ? $pdf->stream($fileName) : $pdf->download($fileName);
        }

        $report = $this->buildReportData($type, $request);
        $title = self::REPORT_TYPES[$type];
        $companyName = Setting::getValue('company_name', 'Logistics & Transport ERP');

        $pdf = Pdf::loadView('reports.pdf', [
            'title' => $title,
            'companyName' => $companyName,
            'columns' => $report['columns'],
            'rows' => $report['rows'],
            'summary' => $report['summary'] ?? [],
            'filters' => $request->only(['from_date', 'to_date', 'status', 'payment_mode']),
        ])->setPaper('a4', 'landscape');

        $fileName = "report-{$type}-".now()->format('Ymd-His').'.pdf';

        return $request->boolean('stream') ? $pdf->stream($fileName) : $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        $type = $request->query('report_type', 'booking');
        if (! array_key_exists($type, self::REPORT_TYPES)) {
            $type = 'booking';
        }

        $report = $this->buildReportData($type, $request);
        $fileName = "report-{$type}-".now()->format('Ymd-His').'.xlsx';
        $tempPath = storage_path('app/'.$fileName);

        $writer = new Writer();
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues($report['columns']));
        foreach ($report['rows'] as $r) {
            $writer->addRow(Row::fromValues(array_values($r)));
        }
        $writer->close();

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function buildReportData(string $type, Request $request): array
    {
        $from = $request->query('from_date');
        $to = $request->query('to_date');
        $vendorId = $request->query('vendor_id');
        $transporterId = $request->query('transporter_id');
        $productId = $request->query('product_id');
        $cityId = $request->query('city_id');
        $destCityId = $request->query('destination_city_id');
        $status = $request->query('status');
        $paymentMode = $request->query('payment_mode');

        return match ($type) {
            'booking' => [
                'columns' => ['Booking #', 'Date', 'Vendor', 'Origin', 'Destinations', 'Qty', 'Vendor Total (₹)', 'Transporter Cost (₹)', 'Gross Profit (₹)', 'Status'],
                'rows' => Booking::with(['vendor', 'pickupCity', 'destinations.destinationCity'])
                    ->when($from, fn ($q) => $q->whereDate('booking_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('booking_date', '<=', $to))
                    ->when($vendorId, fn ($q) => $q->where('vendor_id', $vendorId))
                    ->when($cityId, fn ($q) => $q->where('pickup_city_id', $cityId))
                    ->when($destCityId, fn ($q) => $q->whereHas('destinations', fn ($dq) => $dq->where('destination_city_id', $destCityId)))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->latest('booking_date')->get()
                    ->map(fn ($b) => [
                        $b->booking_number,
                        $b->booking_date->format('Y-m-d'),
                        $b->vendor?->vendor_name ?? '',
                        $b->pickupCity?->name ?? '',
                        $b->destinations->pluck('destinationCity.name')->unique()->join(', '),
                        (float) $b->total_quantity,
                        (float) $b->total_vendor_amount,
                        (float) $b->effective_transporter_cost,
                        (float) $b->gross_profit,
                        $b->status,
                    ])->all(),
            ],

            'vendor' => [
                'columns' => ['Vendor Code', 'Vendor Name', 'Mobile', 'City', 'Bookings', 'Total Billed (₹)', 'Paid (₹)', 'Outstanding (₹)'],
                'rows' => Vendor::with('city')
                    ->when($vendorId, fn ($q) => $q->where('id', $vendorId))
                    ->when($cityId, fn ($q) => $q->where('city_id', $cityId))
                    ->orderBy('vendor_name')->get()
                    ->map(function ($v) use ($from, $to) {
                        $bks = $v->bookings()->where('status', '!=', 'cancelled')
                            ->when($from, fn ($q) => $q->whereDate('booking_date', '>=', $from))
                            ->when($to, fn ($q) => $q->whereDate('booking_date', '<=', $to))
                            ->get();

                        return [
                            $v->vendor_code,
                            $v->vendor_name,
                            $v->mobile,
                            $v->city?->name ?? '',
                            $bks->count(),
                            (float) $bks->sum('total_vendor_amount'),
                            (float) $bks->sum('paid_amount'),
                            (float) $v->outstanding_balance,
                        ];
                    })->all(),
            ],

            'product' => [
                'columns' => ['Product Code', 'Product Name', 'Booked Qty', 'Dispatched Qty', 'Delivered Qty', 'Vendor Revenue (₹)', 'Transporter Cost (₹)', 'Gross Profit (₹)'],
                'rows' => BookingItem::query()
                    ->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
                    ->join('products', 'products.id', '=', 'booking_items.product_id')
                    ->where('bookings.status', '!=', 'cancelled')
                    ->when($from, fn ($q) => $q->whereDate('bookings.booking_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('bookings.booking_date', '<=', $to))
                    ->when($productId, fn ($q) => $q->where('products.id', $productId))
                    ->groupBy('products.id', 'products.product_code', 'products.product_name')
                    ->select(
                        'products.product_code',
                        'products.product_name',
                        DB::raw('SUM(booking_items.quantity) as qty'),
                        DB::raw('SUM(booking_items.dispatched_quantity) as d_qty'),
                        DB::raw('SUM(booking_items.delivered_quantity) as dlv_qty'),
                        DB::raw('SUM(booking_items.vendor_charge) as rev'),
                        DB::raw('SUM(booking_items.transporter_cost) as cost'),
                        DB::raw('SUM(booking_items.item_profit) as profit')
                    )->get()
                    ->map(fn ($r) => [$r->product_code, $r->product_name, (float) $r->qty, (float) $r->d_qty, (float) $r->dlv_qty, (float) $r->rev, (float) $r->cost, (float) $r->profit])->all(),
            ],

            'city' => [
                'columns' => ['Destination City', 'Shipments', 'Vendor Charges (₹)', 'Transporter Cost (₹)', 'Gross Profit (₹)'],
                'rows' => BookingDestination::query()
                    ->join('bookings', 'bookings.id', '=', 'booking_destinations.booking_id')
                    ->join('cities', 'cities.id', '=', 'booking_destinations.destination_city_id')
                    ->where('bookings.status', '!=', 'cancelled')
                    ->when($from, fn ($q) => $q->whereDate('bookings.booking_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('bookings.booking_date', '<=', $to))
                    ->when($destCityId ?: $cityId, fn ($q, $c) => $q->where('cities.id', $c))
                    ->groupBy('cities.id', 'cities.name')
                    ->select(
                        'cities.name',
                        DB::raw('COUNT(booking_destinations.id) as cnt'),
                        DB::raw('SUM(booking_destinations.vendor_charge_subtotal) as rev'),
                        DB::raw('SUM(booking_destinations.transporter_cost_subtotal) as cost')
                    )->get()
                    ->map(fn ($r) => [$r->name, (int) $r->cnt, (float) $r->rev, (float) $r->cost, (float) ($r->rev - $r->cost)])->all(),
            ],

            'route' => [
                'columns' => ['Origin City', 'Destination City', 'Shipments', 'Vendor Charges (₹)', 'Transporter Cost (₹)', 'Gross Profit (₹)'],
                'rows' => BookingDestination::query()
                    ->join('bookings', 'bookings.id', '=', 'booking_destinations.booking_id')
                    ->join('cities as o', 'o.id', '=', 'bookings.pickup_city_id')
                    ->join('cities as d', 'd.id', '=', 'booking_destinations.destination_city_id')
                    ->where('bookings.status', '!=', 'cancelled')
                    ->when($from, fn ($q) => $q->whereDate('bookings.booking_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('bookings.booking_date', '<=', $to))
                    ->when($cityId, fn ($q) => $q->where('o.id', $cityId))
                    ->when($destCityId, fn ($q) => $q->where('d.id', $destCityId))
                    ->groupBy('o.name', 'd.name')
                    ->select(
                        'o.name as orig',
                        'd.name as dest',
                        DB::raw('COUNT(booking_destinations.id) as cnt'),
                        DB::raw('SUM(booking_destinations.vendor_charge_subtotal) as rev'),
                        DB::raw('SUM(booking_destinations.transporter_cost_subtotal) as cost')
                    )->get()
                    ->map(fn ($r) => [$r->orig, $r->dest, (int) $r->cnt, (float) $r->rev, (float) $r->cost, (float) ($r->rev - $r->cost)])->all(),
            ],

            'dispatch' => [
                'columns' => ['Dispatch #', 'Date', 'Booking #', 'Destination', 'Transporter', 'Vehicle', 'LR #', 'Freight Cost (₹)', 'Status'],
                'rows' => Dispatch::with(['booking', 'destination.destinationCity', 'transporter', 'vehicle'])
                    ->when($from, fn ($q) => $q->whereDate('dispatch_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('dispatch_date', '<=', $to))
                    ->when($transporterId, fn ($q) => $q->where('transporter_id', $transporterId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->latest('dispatch_date')->get()
                    ->map(fn ($d) => [
                        $d->dispatch_number,
                        $d->dispatch_date->format('Y-m-d'),
                        $d->booking?->booking_number ?? '',
                        $d->destination?->destinationCity?->name ?? '',
                        $d->transporter?->transporter_name ?? '',
                        $d->vehicle?->vehicle_number ?? '',
                        $d->lr_number ?? '',
                        (float) $d->actual_transport_cost,
                        $d->status,
                    ])->all(),
            ],

            'delivery' => [
                'columns' => ['Delivery #', 'Date', 'Dispatch #', 'Booking #', 'Destination', 'Receiver', 'Status'],
                'rows' => Delivery::with(['dispatch.booking', 'dispatch.destination.destinationCity'])
                    ->when($from, fn ($q) => $q->whereDate('delivery_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('delivery_date', '<=', $to))
                    ->when($status, fn ($q) => $q->where('delivery_status', $status))
                    ->latest('delivery_date')->get()
                    ->map(fn ($dlv) => [
                        $dlv->delivery_number,
                        $dlv->delivery_date->format('Y-m-d'),
                        $dlv->dispatch?->dispatch_number ?? '',
                        $dlv->dispatch?->booking?->booking_number ?? '',
                        $dlv->dispatch?->destination?->destinationCity?->name ?? '',
                        $dlv->receiver_name,
                        $dlv->delivery_status,
                    ])->all(),
            ],

            'vendor_collection' => [
                'columns' => ['Receipt #', 'Date', 'Vendor', 'Booking #', 'Type', 'Mode', 'Reference', 'Amount (₹)'],
                'rows' => BookingPayment::with(['vendor', 'booking'])
                    ->where('status', 'completed')
                    ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
                    ->when($vendorId, fn ($q) => $q->where('vendor_id', $vendorId))
                    ->when($paymentMode, fn ($q) => $q->where('payment_mode', $paymentMode))
                    ->latest('payment_date')->get()
                    ->map(fn ($p) => [
                        $p->receipt_number,
                        $p->payment_date->format('Y-m-d'),
                        $p->vendor?->vendor_name ?? '',
                        $p->booking?->booking_number ?? 'On Account',
                        $p->transaction_type,
                        $p->payment_mode,
                        $p->transaction_reference ?? '',
                        (float) $p->amount,
                    ])->all(),
            ],

            'transporter_payment' => [
                'columns' => ['Voucher #', 'Date', 'Transporter', 'Dispatch #', 'Mode', 'Reference', 'Amount (₹)'],
                'rows' => TransporterPayment::with(['transporter', 'transporterExpense.dispatch'])
                    ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
                    ->when($transporterId, fn ($q) => $q->where('transporter_id', $transporterId))
                    ->when($paymentMode, fn ($q) => $q->where('payment_mode', $paymentMode))
                    ->latest('payment_date')->get()
                    ->map(fn ($p) => [
                        $p->voucher_number,
                        $p->payment_date->format('Y-m-d'),
                        $p->transporter?->transporter_name ?? '',
                        $p->transporterExpense?->dispatch?->dispatch_number ?? 'On Account',
                        $p->payment_mode,
                        $p->transaction_reference ?? '',
                        (float) $p->amount,
                    ])->all(),
            ],

            'expense' => [
                'columns' => ['Expense #', 'Date', 'Category', 'Booking #', 'Mode', 'Description', 'Amount (₹)'],
                'rows' => Expense::with(['category', 'booking'])
                    ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
                    ->when($paymentMode, fn ($q) => $q->where('payment_mode', $paymentMode))
                    ->latest('expense_date')->get()
                    ->map(fn ($e) => [
                        $e->expense_number,
                        $e->expense_date->format('Y-m-d'),
                        $e->category?->name ?? '',
                        $e->booking?->booking_number ?? 'General',
                        $e->payment_mode,
                        $e->description ?? '',
                        (float) $e->amount,
                    ])->all(),
            ],

            'profit_loss' => [
                'columns' => ['Booking #', 'Date', 'Vendor', 'Booked Revenue (₹)', 'Transporter Cost (₹)', 'Expenses (₹)', 'Gross Profit (₹)', 'Net Profit (₹)'],
                'rows' => $this->profitLossService->bookingBreakdown($from, $to, $vendorId ? (int) $vendorId : null)
                    ->map(fn ($row) => [
                        $row['booking']->booking_number,
                        $row['booking']->booking_date->format('Y-m-d'),
                        $row['booking']->vendor?->vendor_name ?? '',
                        (float) $row['revenue'],
                        (float) $row['transporter_cost'],
                        (float) $row['expenses'],
                        (float) $row['gross_profit'],
                        (float) $row['net_profit'],
                    ])->all(),
                'summary' => $this->profitLossService->summary($from, $to, $vendorId ? (int) $vendorId : null),
            ],

            'outstanding' => [
                'columns' => ['Party Type', 'Code', 'Party Name', 'Mobile', 'Outstanding Balance (₹)'],
                'rows' => collect()
                    ->merge(Vendor::orderBy('vendor_name')->get()->map(fn ($v) => [
                        'Vendor (Receivable)', $v->vendor_code, $v->vendor_name, $v->mobile, (float) $v->outstanding_balance,
                    ])->filter(fn ($r) => $r[4] != 0.0))
                    ->merge(Transporter::orderBy('transporter_name')->get()->map(fn ($t) => [
                        'Transporter (Payable)', $t->transporter_code, $t->transporter_name, $t->mobile, (float) $t->outstanding_balance,
                    ])->filter(fn ($r) => $r[4] != 0.0))
                    ->values()->all(),
            ],

            'cancelled_booking' => [
                'columns' => ['Booking #', 'Booking Date', 'Vendor', 'Cancelled At', 'Cancelled By', 'Original Amount (₹)', 'Reason'],
                'rows' => Booking::with(['vendor', 'cancelledByUser'])
                    ->where('status', 'cancelled')
                    ->when($from, fn ($q) => $q->whereDate('booking_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('booking_date', '<=', $to))
                    ->when($vendorId, fn ($q) => $q->where('vendor_id', $vendorId))
                    ->latest('cancelled_at')->get()
                    ->map(fn ($b) => [
                        $b->booking_number,
                        $b->booking_date->format('Y-m-d'),
                        $b->vendor?->vendor_name ?? '',
                        $b->cancelled_at?->format('Y-m-d H:i') ?? '',
                        $b->cancelledByUser?->name ?? '',
                        (float) $b->total_vendor_amount,
                        $b->cancellation_reason ?? '',
                    ])->all(),
            ],
        };
    }
}
