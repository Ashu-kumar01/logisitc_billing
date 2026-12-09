@extends('layouts.app')
@section('title', $vendor->vendor_name)
@section('page_title', $vendor->vendor_name.' ('.$vendor->vendor_code.')')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('vendors.index') }}">Vendors</a></li>
    <li class="breadcrumb-item active">{{ $vendor->vendor_code }}</li>
@endsection
@section('page_actions')
    @can('ledgers.view')
        <a href="{{ route('ledgers.vendors', ['vendor_id' => $vendor->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-text me-1"></i> Ledger</a>
    @endcan
    @can('bookings.create')
        <a href="{{ route('bookings.create', ['vendor_id' => $vendor->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> New Booking</a>
    @endcan
    @can('masters.manage')
        <a href="{{ route('vendors.edit', $vendor) }}" class="btn btn-light border btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
    @endcan
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <x-erp.card title="Vendor Summary">
            <div class="p-3 bg-light rounded-3 mb-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-semibold">Current Outstanding</span>
                <span class="fs-5 fw-bold tabular-nums {{ bccomp($vendor->outstanding_balance, '0', 2) > 0 ? 'text-danger' : 'text-success' }}">
                    ₹{{ number_format((float) $vendor->outstanding_balance, 2) }}
                </span>
            </div>
            <dl class="row small mb-0">
                <dt class="col-sm-4 text-muted">Contact Person</dt><dd class="col-sm-8">{{ $vendor->contact_person ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Mobile</dt><dd class="col-sm-8">{{ $vendor->mobile }} {{ $vendor->alternate_mobile ? '/ '.$vendor->alternate_mobile : '' }}</dd>
                <dt class="col-sm-4 text-muted">Email</dt><dd class="col-sm-8">{{ $vendor->email ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">GST / PAN</dt><dd class="col-sm-8">{{ $vendor->gst_number ?? '—' }} / {{ $vendor->pan_number ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">City / State</dt><dd class="col-sm-8">{{ $vendor->city?->name ?? '—' }}, {{ $vendor->state?->name ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Address</dt><dd class="col-sm-8">{{ $vendor->full_address ?? '—' }}</dd>
                <dt class="col-sm-4 text-muted">Payment Terms</dt><dd class="col-sm-8">{{ $vendor->payment_terms }}</dd>
                <dt class="col-sm-4 text-muted">Status</dt><dd class="col-sm-8"><x-erp.status-badge :status="$vendor->status" /></dd>
            </dl>
        </x-erp.card>

        <x-erp.card title="Export Complete Vendor Statement (PDF)">
            <form method="GET" action="{{ route('vendors.statement-pdf', $vendor) }}" target="_blank" class="row g-2 align-items-end">
                <div class="col-6">
                    <label for="stmt_from" class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" id="stmt_from" name="from_date" value="{{ now()->startOfMonth()->toDateString() }}" class="form-control form-control-sm">
                </div>
                <div class="col-6">
                    <label for="stmt_to" class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" id="stmt_to" name="to_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 d-grid">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-eye me-1"></i> View PDF</button>
                </div>
                <div class="col-6 d-grid">
                    <button type="submit" name="download" value="1" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i> Download PDF</button>
                </div>
            </form>
        </x-erp.card>

        <x-erp.card title="Vendor Documents">
            @can('masters.manage')
            <form method="POST" action="{{ route('vendors.documents.store', $vendor) }}" enctype="multipart/form-data" class="mb-3 border-bottom pb-3">
                @csrf
                <div class="row g-2">
                    <div class="col-md-6"><input type="text" name="title" class="form-control form-control-sm" placeholder="Document Title" required></div>
                    <div class="col-md-6">
                        <select name="document_type" class="form-select form-select-sm" required>
                            <option value="gst_certificate">GST Certificate</option>
                            <option value="pan_card">PAN Card</option>
                            <option value="agreement">Transport Agreement</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-9"><input type="file" name="file" class="form-control form-control-sm" required></div>
                    <div class="col-3 d-grid"><button type="submit" class="btn btn-sm btn-primary">Upload</button></div>
                </div>
            </form>
            @endcan

            @if($vendor->documents->count())
                <ul class="list-group list-group-flush small">
                    @foreach($vendor->documents as $doc)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <a href="{{ asset('storage/'.$doc->file_path) }}" target="_blank" class="fw-semibold text-decoration-none">{{ $doc->title }}</a>
                                <div class="text-muted">{{ $doc->original_name }}</div>
                            </div>
                            @can('masters.manage')
                            <form method="POST" action="{{ route('vendors.documents.destroy', [$vendor, $doc]) }}" data-confirm="Remove this document?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-muted mb-0">No documents uploaded yet.</p>
            @endif
        </x-erp.card>
    </div>

    <div class="col-lg-7">
        <x-erp.card title="Booking History">
            @if($bookings->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr>
                            <th>Booking #</th>
                            <th>Date</th>
                            <th>Destinations</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                        </tr>
                    </x-slot:head>
                    @foreach($bookings as $bk)
                        <tr>
                            <td><a href="{{ route('bookings.show', $bk) }}" class="fw-semibold text-decoration-none">{{ $bk->booking_number }}</a></td>
                            <td class="small">{{ $bk->booking_date->format('d M Y') }}</td>
                            <td class="small">{{ $bk->destinations->pluck('destinationCity.name')->unique()->join(', ') }}</td>
                            <td class="text-end tabular-nums">₹{{ number_format((float) $bk->total_vendor_amount, 2) }}</td>
                            <td class="text-end tabular-nums text-danger">₹{{ number_format((float) $bk->balance_amount, 2) }}</td>
                            <td><x-erp.status-badge :status="$bk->status" /></td>
                        </tr>
                    @endforeach
                </x-erp.table>
                <div class="mt-2">{{ $bookings->links() }}</div>
            @else
                <p class="small text-muted mb-0">No bookings recorded yet.</p>
            @endif
        </x-erp.card>

        <x-erp.card title="Payment History">
            @if($payments->count())
                <x-erp.table>
                    <x-slot:head>
                        <tr>
                            <th>Receipt #</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Mode</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </x-slot:head>
                    @foreach($payments as $pay)
                        <tr>
                            <td class="fw-semibold">{{ $pay->receipt_number }}</td>
                            <td class="small">{{ $pay->payment_date->format('d M Y') }}</td>
                            <td><x-erp.status-badge :status="$pay->transaction_type" /></td>
                            <td class="small text-uppercase">{{ str_replace('_', ' ', $pay->payment_mode) }}</td>
                            <td class="text-end tabular-nums fw-semibold">₹{{ number_format((float) $pay->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </x-erp.table>
                <div class="mt-2">{{ $payments->links() }}</div>
            @else
                <p class="small text-muted mb-0">No payments recorded yet.</p>
            @endif
        </x-erp.card>
    </div>
</div>
@endsection
