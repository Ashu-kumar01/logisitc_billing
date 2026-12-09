@extends('layouts.app')
@section('title', 'Edit Company')
@section('page_title', 'Edit Company: '.$company->name)
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.companies.index') }}">Companies</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<x-erp.card title="Company Configuration">
    <form method="POST" action="{{ route('super-admin.companies.update', $company) }}" enctype="multipart/form-data" data-loading>
        @csrf @method('PUT')
        <div class="row">
            <div class="col-md-4"><x-erp.form-input name="name" label="Company Name" :value="$company->name" required /></div>
            <div class="col-md-4"><x-erp.form-input name="email" label="Email" type="email" :value="$company->email" required /></div>
            <div class="col-md-4"><x-erp.form-input name="mobile" label="Mobile" :value="$company->mobile" required /></div>
            <div class="col-md-4"><x-erp.form-input name="gst_number" label="GST Number" :value="$company->gst_number" /></div>
            <div class="col-md-4">
                <x-erp.form-select name="status" label="Company Status" required :placeholder="null">
                    @foreach(['active', 'inactive', 'suspended'] as $st)<option value="{{ $st }}" @selected($company->status === $st)>{{ ucfirst($st) }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="subscription_status" label="Subscription Status" required :placeholder="null">
                    @foreach(['trial', 'active', 'expired', 'cancelled'] as $st)<option value="{{ $st }}" @selected($company->subscription_status === $st)>{{ ucfirst($st) }}</option>@endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="subscription_starts_at" label="Subscription Start" type="date" :value="$company->subscription_starts_at?->format('Y-m-d')" /></div>
            <div class="col-md-4"><x-erp.form-input name="subscription_ends_at" label="Subscription Expiry" type="date" :value="$company->subscription_ends_at?->format('Y-m-d')" /></div>
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Logo (Optional)</label>
                    <input type="file" name="logo" class="form-control">
                </div>
            </div>
            <div class="col-12"><x-erp.form-input name="address" label="Address" :value="$company->address" /></div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">Save Changes</x-erp.button>
            <a href="{{ route('super-admin.companies.show', $company) }}" class="btn btn-light border">Back</a>
        </div>
    </form>
</x-erp.card>
@endsection
