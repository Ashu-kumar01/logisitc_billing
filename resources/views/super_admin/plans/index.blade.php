@extends('layouts.app')
@section('title', 'Plan Management')
@section('page_title', 'Subscription Plan Management')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Super Admin</a></li>
    <li class="breadcrumb-item active">Plans</li>
@endsection

@section('content')
<div class="row g-3">
    @foreach($plans as $plan)
        <div class="col-lg-6">
            <x-erp.card :title="$plan->name.' ('.$plan->duration_months.' Months)'">
                <form method="POST" action="{{ route('super-admin.plans.update', $plan) }}">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-6"><x-erp.form-input name="name" label="Plan Name" :value="$plan->name" required class="form-control-sm" /></div>
                        <div class="col-md-6"><x-erp.form-input name="badge_text" label="Badge Text" :value="$plan->badge_text" class="form-control-sm" /></div>
                        <div class="col-md-6"><x-erp.form-input name="original_price" label="Original Price (₹)" type="number" step="0.01" :value="$plan->original_price" required class="form-control-sm" /></div>
                        <div class="col-md-6"><x-erp.form-input name="discounted_price" label="Discounted Price (₹)" type="number" step="0.01" :value="$plan->discounted_price" required class="form-control-sm" /></div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Description</label>
                            <input type="text" name="description" value="{{ $plan->description }}" class="form-control form-control-sm mb-2">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Features (One per line)</label>
                            <textarea name="features_text" rows="4" class="form-control form-control-sm mb-2">{{ implode("\n", $plan->features ?? []) }}</textarea>
                        </div>
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_popular" value="1" id="pop_{{ $plan->id }}" @checked($plan->is_popular)>
                                <label class="form-check-label small" for="pop_{{ $plan->id }}">Mark Most Popular</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act_{{ $plan->id }}" @checked($plan->is_active)>
                                <label class="form-check-label small" for="act_{{ $plan->id }}">Active</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm mt-2"><i class="bi bi-save me-1"></i> Save Plan</button>
                </form>
            </x-erp.card>
        </div>
    @endforeach
</div>
@endsection
