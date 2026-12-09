@extends('layouts.app')
@section('title', isset($product) ? 'Edit Product' : 'Add Product')
@section('page_title', isset($product) ? 'Edit Product: '.$product->product_name : 'Add New Product')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
    <li class="breadcrumb-item active">{{ isset($product) ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
@php $isEdit = isset($product); @endphp
<x-erp.card title="Product Information">
    <form method="POST" action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" data-loading>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <div class="row">
            <div class="col-md-3"><x-erp.form-input name="product_code" label="Product Code" :value="$isEdit ? $product->product_code : $nextCode" required /></div>
            <div class="col-md-5"><x-erp.form-input name="product_name" label="Product Name" :value="$product->product_name ?? ''" required /></div>
            <div class="col-md-4">
                <x-erp.form-select name="category_id" label="Category">
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4">
                <x-erp.form-select name="unit_id" label="Default Unit" required>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" @selected(old('unit_id', $product->unit_id ?? '') == $u->id)>{{ $u->name }} ({{ $u->short_code }})</option>
                    @endforeach
                </x-erp.form-select>
            </div>
            <div class="col-md-4"><x-erp.form-input name="hsn_code" label="HSN Code" :value="$product->hsn_code ?? ''" /></div>
            <div class="col-md-4">
                <x-erp.form-select name="status" label="Status" required :placeholder="null">
                    <option value="active" @selected(old('status', $product->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $product->status ?? '') === 'inactive')>Inactive</option>
                </x-erp.form-select>
            </div>
            <div class="col-12">
                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold small">Description</label>
                    <textarea id="description" name="description" rows="2" class="form-control">{{ old('description', $product->description ?? '') }}</textarea>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <x-erp.button variant="primary" icon="bi-save">{{ $isEdit ? 'Update Product' : 'Save Product' }}</x-erp.button>
            <a href="{{ route('products.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</x-erp.card>
@endsection
