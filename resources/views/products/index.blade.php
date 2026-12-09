@extends('layouts.app')
@section('title', 'Products & Units')
@section('page_title', 'Product Master')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Products</li>
@endsection
@section('page_actions')
    @can('masters.manage')
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#unitModal"><i class="bi bi-rulers me-1"></i> Add Unit</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#catModal"><i class="bi bi-folder-plus me-1"></i> Add Category</button>
        <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
    @endcan
@endsection

@section('content')
<div class="erp-card mb-3">
    <form method="GET" class="p-3 row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Code, name, HSN...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Category</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button>
            <a href="{{ route('products.index') }}" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="erp-card">
    @if($products->count())
        <x-erp.table>
            <x-slot:head>
                <tr>
                    <th>Code</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>HSN Code</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($products as $p)
                <tr>
                    <td><code>{{ $p->product_code }}</code></td>
                    <td class="fw-semibold"><a href="{{ route('products.show', $p) }}" class="text-decoration-none">{{ $p->product_name }}</a></td>
                    <td class="small">{{ $p->category?->name ?? '—' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $p->unit?->name }} ({{ $p->unit?->short_code }})</span></td>
                    <td class="small">{{ $p->hsn_code ?? '—' }}</td>
                    <td><x-erp.status-badge :status="$p->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('products.show', $p) }}" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                        @can('masters.manage')
                            <a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('products.destroy', $p) }}" class="d-inline" data-confirm="Delete product {{ $p->product_name }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-erp.table>
        <x-erp.pagination :paginator="$products" />
    @else
        <x-erp.empty-state title="No products found" />
    @endif
</div>

@can('masters.manage')
<x-erp.modal id="unitModal" title="Add Custom Unit">
    <form method="POST" action="{{ route('units.store') }}">
        @csrf
        <x-erp.form-input name="name" label="Unit Name (e.g. Drum, Pallet)" required />
        <x-erp.form-input name="short_code" label="Short Code (e.g. drm, plt)" required />
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="allows_decimal" value="1" id="allows_decimal">
            <label class="form-check-label small" for="allows_decimal">Allows decimal quantities (e.g. KG, Ton)</label>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Save Unit</button>
    </form>
</x-erp.modal>

<x-erp.modal id="catModal" title="Add Product Category">
    <form method="POST" action="{{ route('categories.store') }}">
        @csrf
        <x-erp.form-input name="name" label="Category Name" required />
        <x-erp.form-input name="description" label="Description" />
        <button type="submit" class="btn btn-primary btn-sm">Save Category</button>
    </form>
</x-erp.modal>
@endcan
@endsection
