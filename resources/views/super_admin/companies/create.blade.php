@extends('layouts.app')
@section('title', 'Register Company')
@section('page_title', 'Register New Tenant Company')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.companies.index') }}">Companies</a></li>
    <li class="breadcrumb-item active">Register</li>
@endsection

@section('content')
<form method="POST" action="{{ route('super-admin.companies.store') }}" enctype="multipart/form-data" data-loading>
    @csrf
    <div class="row g-3">
        <div class="col-lg-7">
            <x-erp.card title="Company Details &amp; Subscription Plan">
                <div class="row">
                    <div class="col-md-6"><x-erp.form-input name="name" label="Company Name" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="email" label="Company Email" type="email" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="mobile" label="Mobile Number" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="gst_number" label="GST Number (Optional)" /></div>
                    <div class="col-12"><x-erp.form-input name="address" label="Address" /></div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="logo" class="form-label fw-semibold small mb-1">Company Logo (Optional)</label>
                            <input type="file" id="logo" name="logo" class="form-control" accept="image/*">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <x-erp.form-select name="status" label="Company Status" required :placeholder="null">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </x-erp.form-select>
                    </div>
                    <div class="col-md-4">
                        <x-erp.form-select name="subscription_plan_id" id="planSelect" label="Subscription Plan" required :placeholder="null">
                            @foreach($plans as $p)
                                <option value="{{ $p->id }}" data-months="{{ $p->duration_months }}">{{ $p->name }} (₹{{ number_format((float) $p->discounted_price, 0) }})</option>
                            @endforeach
                        </x-erp.form-select>
                    </div>
                    <div class="col-md-4"><x-erp.form-input name="subscription_starts_at" id="subStart" label="Start Date" type="date" :value="now()->toDateString()" required /></div>
                    <div class="col-md-4"><x-erp.form-input name="subscription_ends_at" id="subEnd" label="Expiry Date" type="date" :value="now()->addMonth()->toDateString()" required /></div>
                </div>
            </x-erp.card>
        </div>

        <div class="col-lg-5">
            <x-erp.card title="Initial Company Admin Account">
                <p class="small text-muted">Unique Company ID &amp; isolated tenant defaults (Units, Categories, Settings) will be initialized automatically.</p>
                <x-erp.form-input name="admin_name" label="Admin Name" required />
                <x-erp.form-input name="admin_email" label="Admin Email (Blank = Company Email)" type="email" />
                <x-erp.form-input name="admin_username" label="Admin Login ID / Username (Auto if blank)" />
                <x-erp.form-input name="admin_password" label="Admin Password (Auto-generated if blank)" type="password" />
                <x-erp.form-input name="admin_password_confirmation" label="Confirm Password" type="password" />
                <div class="d-grid gap-2 mt-3">
                    <x-erp.button variant="primary" icon="bi-building-check" class="justify-content-center">Register &amp; Initialize Workspace</x-erp.button>
                    <a href="{{ route('super-admin.companies.index') }}" class="btn btn-light border btn-sm">Cancel</a>
                </div>
            </x-erp.card>
        </div>
    </div>
</form>

@push('scripts')
<script>
const planSel = document.getElementById('planSelect');
const startInp = document.getElementById('subStart');
const endInp = document.getElementById('subEnd');
function syncExpiry() {
    const months = parseInt(planSel.selectedOptions[0]?.dataset.months || 1);
    const dt = new Date(startInp.value || new Date());
    dt.setMonth(dt.getMonth() + months);
    endInp.value = dt.toISOString().slice(0, 10);
}
planSel.addEventListener('change', syncExpiry);
startInp.addEventListener('change', syncExpiry);
syncExpiry();
</script>
@endpush
@endsection
