@extends('layouts.public')
@section('meta_title', 'Register Your Logistics Company — 14-Day Free Trial')
@section('meta_description', 'Create your isolated company workspace with Company Admin login, staff permissions, and instant 14-day trial access.')
@section('canonical_url', route('public.signup'))

@section('content')
<section class="py-5">
    <div class="container" style="max-width:760px;">
        <div class="text-center mb-4">
            <h1 class="h2 fw-bold">Register Your Logistics Company</h1>
            <p class="text-muted small">Get an isolated workspace, unique Company ID, and Admin account in under a minute.</p>
        </div>

        <div class="erp-card p-4 shadow-sm">
            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('public.signup.submit') }}" data-loading>
                @csrf
                <h2 class="h6 fw-bold text-primary border-bottom pb-2 mb-3">Company Information</h2>
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><x-erp.form-input name="name" label="Company Name" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="email" label="Company / Admin Email" type="email" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="mobile" label="Mobile Number" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="gst_number" label="GST Number (Optional)" /></div>
                    <div class="col-12"><x-erp.form-input name="address" label="Company Address" /></div>
                    <div class="col-12">
                        <x-erp.form-select name="subscription_plan_id" label="Select Plan (Starts with 14-Day Trial)">
                            @foreach($plans as $p)
                                <option value="{{ $p->id }}" @selected(old('subscription_plan_id', $selectedPlanId) == $p->id)>
                                    {{ $p->name }} — ₹{{ number_format((float) $p->discounted_price, 0) }} ({{ $p->validity_label }})
                                </option>
                            @endforeach
                        </x-erp.form-select>
                    </div>
                </div>

                <h2 class="h6 fw-bold text-primary border-bottom pb-2 mb-3">Company Admin Login Credentials</h2>
                <div class="row g-3">
                    <div class="col-md-6"><x-erp.form-input name="admin_name" label="Admin Full Name" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="admin_username" label="Admin Username / Login ID" required placeholder="e.g. apex_admin" /></div>
                    <div class="col-md-6"><x-erp.form-input name="admin_password" label="Password" type="password" required /></div>
                    <div class="col-md-6"><x-erp.form-input name="admin_password_confirmation" label="Confirm Password" type="password" required /></div>
                </div>

                <div class="d-grid mt-3">
                    <x-erp.button variant="primary" icon="bi-rocket-takeoff" class="justify-content-center py-2">Create Isolated Company Workspace</x-erp.button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
