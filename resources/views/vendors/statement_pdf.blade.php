<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Vendor Statement — {{ $vendor->vendor_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 14px; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 7px 9px; }
        .section-title { font-size: 11px; font-weight: bold; color: #1e3a8a; background: #eff6ff; border-left: 3px solid #2563eb; padding: 4px 8px; margin: 12px 0 6px; }
        .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 4px 6px; vertical-align: top; }
        .data-table th { background: #e2e8f0; font-size: 8.5px; text-transform: uppercase; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #64748b; }
        .text-danger { color: #dc2626; }
        .text-success { color: #059669; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 6px; width: 25%; background: #f8fafc; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 8px; background: #e2e8f0; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width:62%;">
                    <div style="font-size:15px;font-weight:bold;color:#1d4ed8;">{{ $company['company_name'] }}</div>
                    <div class="muted">{{ $company['company_address'] }}</div>
                    <div class="muted">Phone: {{ $company['company_phone'] }} {{ $company['company_email'] ? '| '.$company['company_email'] : '' }}</div>
                    @if(!empty($company['company_gstin']))
                        <div class="bold">GSTIN: {{ $company['company_gstin'] }}</div>
                    @endif
                </td>
                <td class="text-right" style="vertical-align:top;">
                    <div style="font-size:12px;font-weight:bold;color:#0f172a;">VENDOR COMPLETE STATEMENT</div>
                    <div class="bold" style="margin-top:3px;">
                        Period:
                        {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('d M Y') : 'Start' }}
                        to
                        {{ $toDate ? \Carbon\Carbon::parse($toDate)->format('d M Y') : 'Today' }}
                    </div>
                    <div class="muted">Generated: {{ now()->format('d M Y, H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-bottom:10px;">
        <tr>
            <td class="box" style="width:55%;vertical-align:top;">
                <div class="muted bold" style="font-size:8px;text-transform:uppercase;">Vendor Details</div>
                <div class="bold" style="font-size:11px;">{{ $vendor->vendor_name }} ({{ $vendor->vendor_code }})</div>
                <div>Mobile: {{ $vendor->mobile }} {{ $vendor->contact_person ? '| Contact: '.$vendor->contact_person : '' }}</div>
                <div>{{ $vendor->full_address ?? '' }} {{ $vendor->city ? '— '.$vendor->city->name : '' }}</div>
                @if($vendor->gst_number)<div>GST: {{ $vendor->gst_number }}</div>@endif
            </td>
            <td style="width:2%;"></td>
            <td class="box" style="width:43%;vertical-align:top;">
                <div class="muted bold" style="font-size:8px;text-transform:uppercase;">Account Summary</div>
                <div><span class="bold">Opening Balance (Before Period):</span> &#8377;{{ number_format((float) $summary['opening_balance'], 2) }}</div>
                <div><span class="bold">Payment Terms:</span> {{ $vendor->payment_terms }}</div>
                <div><span class="bold">Period Closing Balance:</span> <span class="bold text-danger">&#8377;{{ number_format((float) $summary['closing_balance'], 2) }}</span></div>
                <div><span class="bold">Current Total Outstanding:</span> <span class="bold text-danger">&#8377;{{ number_format((float) $summary['overall_outstanding'], 2) }}</span></div>
            </td>
        </tr>
    </table>

    <table class="kpi-table" style="margin-bottom:10px;">
        <tr>
            <td>
                <div class="muted" style="font-size:8px;">BOOKINGS IN PERIOD</div>
                <div class="bold" style="font-size:12px;">{{ $summary['booking_count'] }} @if($summary['cancelled_count'])<span class="muted" style="font-size:8px;">(+{{ $summary['cancelled_count'] }} cancelled)</span>@endif</div>
            </td>
            <td>
                <div class="muted" style="font-size:8px;">TOTAL BILLED</div>
                <div class="bold" style="font-size:12px;">&#8377;{{ number_format((float) $summary['total_billed'], 2) }}</div>
            </td>
            <td>
                <div class="muted" style="font-size:8px;">PAYMENTS COLLECTED</div>
                <div class="bold text-success" style="font-size:12px;">&#8377;{{ number_format((float) $summary['total_collected'], 2) }}</div>
            </td>
            <td>
                <div class="muted" style="font-size:8px;">REFUNDS ISSUED</div>
                <div class="bold text-danger" style="font-size:12px;">&#8377;{{ number_format((float) $summary['total_refunded'], 2) }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">1. Bookings &amp; Product Consignments ({{ $bookings->count() }})</div>
    @if($bookings->count())
        <table class="data-table">
            <thead>
                <tr>
                    <th>Booking #</th>
                    <th>Date</th>
                    <th>Route &amp; Products</th>
                    <th class="text-right">Total (&#8377;)</th>
                    <th class="text-right">Paid (&#8377;)</th>
                    <th class="text-right">Balance (&#8377;)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bookings as $bk)
                    <tr>
                        <td class="bold">{{ $bk->booking_number }}</td>
                        <td style="white-space:nowrap;">{{ $bk->booking_date->format('d M Y') }}</td>
                        <td>
                            @foreach($bk->destinations as $dest)
                                <div style="margin-bottom:2px;">
                                    <span class="bold">{{ $bk->pickupCity?->name }} &rarr; {{ $dest->destinationCity?->name }}</span>
                                    ({{ $dest->receiver_name }}):
                                    @foreach($dest->items as $item)
                                        {{ $item->product?->product_name }} [{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_code }} @ &#8377;{{ number_format((float) $item->vendor_rate_amount, 2) }} = &#8377;{{ number_format((float) $item->vendor_charge, 2) }}]@if(!$loop->last), @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </td>
                        <td class="text-right bold">&#8377;{{ number_format((float) $bk->total_vendor_amount, 2) }}</td>
                        <td class="text-right text-success">&#8377;{{ number_format((float) $bk->paid_amount, 2) }}</td>
                        <td class="text-right text-danger bold">&#8377;{{ number_format((float) $bk->balance_amount, 2) }}</td>
                        <td><span class="badge">{{ strtoupper(str_replace('_', ' ', $bk->status)) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="muted" style="padding:6px 0;">No bookings found in the selected date range.</div>
    @endif

    <div class="section-title">2. Vendor Payments &amp; Refunds ({{ $payments->count() }})</div>
    @if($payments->count())
        <table class="data-table">
            <thead>
                <tr>
                    <th>Receipt #</th>
                    <th>Date</th>
                    <th>Booking #</th>
                    <th>Type</th>
                    <th>Mode / Reference</th>
                    <th class="text-right">Amount (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $p)
                    <tr>
                        <td class="bold">{{ $p->receipt_number }}</td>
                        <td>{{ $p->payment_date->format('d M Y') }}</td>
                        <td>{{ $p->booking?->booking_number ?? 'On Account' }}</td>
                        <td>{{ strtoupper($p->transaction_type) }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $p->payment_mode)) }} {{ $p->transaction_reference ? '('.$p->transaction_reference.')' : '' }}</td>
                        <td class="text-right bold {{ $p->transaction_type === 'refund' ? 'text-danger' : 'text-success' }}">
                            {{ $p->transaction_type === 'refund' ? '-' : '' }}&#8377;{{ number_format((float) $p->amount, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="muted" style="padding:6px 0;">No payment transactions found in the selected date range.</div>
    @endif

    <div class="section-title">3. Ledger Statement Entries ({{ $ledgerEntries->count() }})</div>
    @if($ledgerEntries->count())
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Voucher #</th>
                    <th>Particulars</th>
                    <th class="text-right">Debit (&#8377;)</th>
                    <th class="text-right">Credit (&#8377;)</th>
                    <th class="text-right">Balance (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ledgerEntries as $le)
                    <tr>
                        <td style="white-space:nowrap;">{{ $le->entry_date->format('d M Y') }}</td>
                        <td>{{ $le->voucher_number ?? '—' }}</td>
                        <td>{{ $le->particulars }}</td>
                        <td class="text-right">{{ bccomp((string) $le->debit, '0', 2) > 0 ? '₹'.number_format((float) $le->debit, 2) : '—' }}</td>
                        <td class="text-right text-success">{{ bccomp((string) $le->credit, '0', 2) > 0 ? '₹'.number_format((float) $le->credit, 2) : '—' }}</td>
                        <td class="text-right bold">&#8377;{{ number_format((float) $le->balance_after, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="muted" style="padding:6px 0;">No ledger entries found in the selected date range.</div>
    @endif
</body>
</html>
