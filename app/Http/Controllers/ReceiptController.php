<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\SequenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $query = Receipt::with(['vendor', 'booking', 'bookingPayment', 'issuedBy'])->latest('issued_at');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('vendor_name', 'like', "%{$search}%"))
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->query('receipt_type')) {
            $query->where('receipt_type', $type);
        }

        return view('receipts.index', [
            'receipts' => $query->paginate(15)->withQueryString(),
            'invoices' => Invoice::with(['booking', 'vendor'])->latest('invoice_date')->take(10)->get(),
        ]);
    }

    public function show(Receipt $receipt): View
    {
        $receipt->load([
            'vendor',
            'booking.pickupCity',
            'booking.destinations.destinationCity',
            'booking.destinations.items.product',
            'booking.destinations.items.unit',
            'booking.charges',
            'bookingPayment',
            'issuedBy',
        ]);

        $company = $this->companyContext();
        $shareUrl = route('receipts.share', $receipt->share_token);
        $whatsappMessage = urlencode(
            "Hello {$receipt->vendor?->vendor_name},\n".
            "Here is your ".ucwords(str_replace('_', ' ', $receipt->receipt_type))." ({$receipt->receipt_number})".
            ($receipt->booking ? " for Booking {$receipt->booking->booking_number}" : '').
            " from {$company['company_name']}.\nView Document: {$shareUrl}"
        );

        return view('receipts.show', [
            'receipt' => $receipt,
            'company' => $company,
            'shareUrl' => $shareUrl,
            'whatsappUrl' => "https://wa.me/?text={$whatsappMessage}",
        ]);
    }

    public function downloadPdf(Receipt $receipt)
    {
        $receipt->load([
            'vendor',
            'booking.pickupCity',
            'booking.destinations.destinationCity',
            'booking.destinations.items.product',
            'booking.destinations.items.unit',
            'booking.charges',
            'bookingPayment',
            'issuedBy',
        ]);

        $receipt->increment('reprint_count');
        $receipt->update(['last_printed_at' => now()]);

        $company = $this->companyContext();
        $pdf = Pdf::loadView('receipts.pdf', compact('receipt', 'company'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("{$receipt->receipt_number}.pdf");
    }

    public function share(string $token): View
    {
        $receipt = Receipt::where('share_token', $token)
            ->with([
                'vendor',
                'booking.pickupCity',
                'booking.destinations.destinationCity',
                'booking.destinations.items.product',
                'booking.destinations.items.unit',
                'booking.charges',
                'bookingPayment',
            ])
            ->firstOrFail();

        return view('receipts.share', [
            'receipt' => $receipt,
            'company' => $this->companyContext(),
        ]);
    }

    public function generateTaxInvoice(Booking $booking): RedirectResponse
    {
        $gstEnabled = Setting::getValue('gst_enabled', '0') === '1';
        $companyGstin = trim((string) Setting::getValue('company_gstin', ''));

        if (! $gstEnabled || $companyGstin === '') {
            return back()->with('error', 'Tax Invoice cannot be generated until GST is enabled and Company GSTIN is configured in Settings.');
        }

        if ($booking->status === 'cancelled') {
            return back()->with('error', 'Cannot generate a Tax Invoice for a cancelled booking.');
        }

        $existing = Invoice::where('booking_id', $booking->id)->where('status', 'issued')->first();
        if ($existing) {
            return redirect()->route('bookings.show', $booking)->with('warning', "Tax Invoice {$existing->invoice_number} already exists for this booking.");
        }

        $subtotal = bcadd((string) $booking->subtotal_vendor_charges, (string) $booking->extra_charges, 2);
        $gstRate = (string) Setting::getValue('gst_rate', '18');
        $halfRate = bcdiv($gstRate, '2', 2);
        $cgst = bcdiv(bcmul($subtotal, $halfRate, 4), '100', 2);
        $sgst = $cgst;
        $totalTax = bcadd($cgst, $sgst, 2);
        $totalAmount = bcadd($subtotal, $totalTax, 2);

        $invoiceNumber = SequenceService::next('invoices', 'invoice_number', 'INV-', 4);

        $invoice = Invoice::create([
            'invoice_number' => $invoiceNumber,
            'booking_id' => $booking->id,
            'vendor_id' => $booking->vendor_id,
            'invoice_date' => now()->toDateString(),
            'subtotal' => $subtotal,
            'cgst_rate' => $halfRate,
            'cgst_amount' => $cgst,
            'sgst_rate' => $halfRate,
            'sgst_amount' => $sgst,
            'igst_rate' => '0.00',
            'igst_amount' => '0.00',
            'total_amount' => $totalAmount,
            'gstin_company' => $companyGstin,
            'gstin_vendor' => $booking->vendor?->gst_number,
            'status' => 'issued',
            'created_by' => Auth::id(),
        ]);

        Receipt::create([
            'receipt_number' => $invoice->invoice_number,
            'receipt_type' => 'tax_invoice',
            'booking_id' => $booking->id,
            'vendor_id' => $booking->vendor_id,
            'issued_by' => Auth::id(),
            'issued_at' => now(),
            'share_token' => Str::random(40),
            'metadata' => ['invoice_id' => $invoice->id],
        ]);

        AuditService::log('tax_invoice_generated', $invoice, null, $invoice->toArray(), "Generated GST Tax Invoice {$invoice->invoice_number} for Booking {$booking->booking_number}");

        return back()->with('success', "Tax Invoice {$invoice->invoice_number} generated.");
    }

    private function companyContext(): array
    {
        return [
            'company_name' => Setting::getValue('company_name', 'Logistics & Transport ERP'),
            'company_tagline' => Setting::getValue('company_tagline', ''),
            'company_address' => Setting::getValue('company_address', ''),
            'company_phone' => Setting::getValue('company_phone', ''),
            'company_email' => Setting::getValue('company_email', ''),
            'company_gstin' => Setting::getValue('company_gstin', ''),
            'company_logo' => Setting::getValue('company_logo', ''),
            'booking_terms' => Setting::getValue('booking_terms', ''),
            'authorized_signatory' => Setting::getValue('authorized_signatory', 'Authorized Signatory'),
        ];
    }
}
