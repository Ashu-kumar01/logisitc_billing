@extends('layouts.app')
@section('title', 'System Settings')
@section('page_title', 'Company, Billing & GST Settings')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" data-loading>
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-lg-7">
            <x-erp.card title="Company Profile (Displayed on Receipts & Reports)">
                <x-erp.form-input name="company_name" label="Company Name" :value="$settings['company_name'] ?? ''" required />
                <x-erp.form-input name="company_tagline" label="Tagline" :value="$settings['company_tagline'] ?? ''" />
                <div class="mb-3">
                    <label for="company_address" class="form-label fw-semibold small">Company Address <span class="text-danger">*</span></label>
                    <textarea id="company_address" name="company_address" rows="2" class="form-control" required>{{ old('company_address', $settings['company_address'] ?? '') }}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-6"><x-erp.form-input name="company_phone" label="Contact Phones" :value="$settings['company_phone'] ?? ''" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="company_email" label="Company Email" type="email" :value="$settings['company_email'] ?? ''" /></div>
                </div>
                <div class="mb-3">
                    <label for="company_logo" class="form-label fw-semibold small">Company Logo (PNG/JPG/WEBP, max 2MB)</label>
                    <input type="file" id="company_logo" name="company_logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                    @if(!empty($settings['company_logo']))
                        <div class="mt-2 small text-muted">Current logo: <code>{{ $settings['company_logo'] }}</code></div>
                    @endif
                </div>
            </x-erp.card>
        </div>

        <div class="col-lg-5">
            <x-erp.card title="Tax / GST & Document Terms">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="gst_enabled" value="1" id="gst_enabled" @checked(($settings['gst_enabled'] ?? '0') === '1')>
                    <label class="form-check-label fw-semibold" for="gst_enabled">Enable GST Tax Invoicing</label>
                    <div class="form-text small">Only enable once Company GSTIN is configured. When off, receipts are properly titled Booking Receipt / Consignment Note instead of Tax Invoice.</div>
                </div>
                <x-erp.form-input name="company_gstin" label="Company GSTIN" :value="$settings['company_gstin'] ?? ''" placeholder="e.g. 22AAAAA0000A1Z5" />
                <x-erp.form-input name="gst_rate" label="Default GST Rate (%)" type="number" step="0.01" :value="$settings['gst_rate'] ?? '18'" />
                <x-erp.form-input name="authorized_signatory" label="Authorized Signatory Label" :value="$settings['authorized_signatory'] ?? 'Authorized Signatory'" />
                <div class="mb-3">
                    <label for="booking_terms" class="form-label fw-semibold small">Booking Receipt Terms &amp; Conditions</label>
                    <textarea id="booking_terms" name="booking_terms" rows="4" class="form-control">{{ old('booking_terms', $settings['booking_terms'] ?? '') }}</textarea>
                </div>
                <x-erp.button variant="primary" icon="bi-save">Save Settings</x-erp.button>
            </x-erp.card>
        </div>
    </div>
</form>
@endsection
