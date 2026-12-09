@extends('layouts.app')
@section('title', 'Receipts & Invoices')
@section('page_title', 'Receipt History & Invoices')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Receipts</li>
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Receipt #, Booking #, Vendor...">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Document Type</label>
            <select name="receipt_type" class="form-select form-select-sm">
                <option value="">All Document Types</option>
                @foreach(['booking_receipt' => 'Booking Receipt', 'payment_receipt' => 'Payment Receipt', 'consignment_note' => 'Consignment Note', 'tax_invoice' => 'Tax Invoice'] as $k => $lbl)
                    <option value="{{ $k }}" @selected(request('receipt_type') === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('receipts.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($receipts->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Receipt #</th>
                    <th>Document Type</th>
                    <th>Vendor</th>
                    <th>Booking #</th>
                    <th>Issued At</th>
                    <th class="text-center">Reprints</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($receipts as $r)
                <tr>
                    <td><a href="{{ route('receipts.show', $r) }}" class="fw-bold text-decoration-none">{{ $r->receipt_number }}</a></td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ ucwords(str_replace('_', ' ', $r->receipt_type)) }}</span></td>
                    <td>{{ $r->vendor?->vendor_name }}</td>
                    <td>
                        @if($r->booking)
                            <a href="{{ route('bookings.show', $r->booking) }}" class="text-decoration-none">{{ $r->booking->booking_number }}</a>
                        @else
                            <span class="text-muted">On Account</span>
                        @endif
                    </td>
                    <td class="small">{{ $r->issued_at?->format('d M Y, H:i') }}</td>
                    <td class="text-center"><span class="badge bg-light text-dark border">{{ $r->reprint_count }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('receipts.show', $r) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i> View / Print</a>
                        <a href="{{ route('receipts.pdf', $r) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-pdf"></i> PDF</a>
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$receipts" />
    @else
        <x-erp.empty-state title="No receipts found" />
    @endif
</div>
@endsection
