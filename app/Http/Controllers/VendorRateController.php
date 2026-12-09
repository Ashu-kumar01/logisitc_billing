<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Vendor;
use App\Models\VendorRate;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorRateController extends Controller
{
    public function index(Request $request): View
    {
        $query = VendorRate::with(['vendor', 'originCity', 'destinationCity', 'product', 'unit'])
            ->latest('id');

        if ($origin = $request->query('origin_city_id')) {
            $query->where('origin_city_id', $origin);
        }
        if ($dest = $request->query('destination_city_id')) {
            $query->where('destination_city_id', $dest);
        }
        if ($vendorId = $request->query('vendor_id')) {
            $query->where('vendor_id', $vendorId);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('vendor_rates.index', [
            'rates' => $query->paginate(15)->withQueryString(),
            'cities' => City::active()->orderBy('name')->get(),
            'vendors' => Vendor::active()->orderBy('vendor_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('vendor_rates.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRate($request);
        $rate = VendorRate::create($validated);
        AuditService::log('vendor_rate_created', $rate, null, $rate->toArray(), 'Created vendor rate');

        return redirect()->route('vendor-rates.index')->with('success', 'Vendor rate added successfully.');
    }

    public function show(VendorRate $vendorRate): View
    {
        $vendorRate->load(['vendor', 'originCity', 'destinationCity', 'product', 'unit']);

        return view('vendor_rates.show', ['rate' => $vendorRate]);
    }

    public function edit(VendorRate $vendorRate): View
    {
        return view('vendor_rates.edit', array_merge(['rate' => $vendorRate], $this->formOptions()));
    }

    public function update(Request $request, VendorRate $vendorRate): RedirectResponse
    {
        $validated = $this->validateRate($request);
        $old = $vendorRate->toArray();
        $vendorRate->update($validated);
        AuditService::log('vendor_rate_updated', $vendorRate, $old, $vendorRate->fresh()->toArray(), 'Updated vendor rate');

        return redirect()->route('vendor-rates.index')->with('success', 'Vendor rate updated.');
    }

    public function destroy(VendorRate $vendorRate): RedirectResponse
    {
        $vendorRate->delete();

        return redirect()->route('vendor-rates.index')->with('success', 'Vendor rate deleted.');
    }

    private function validateRate(Request $request): array
    {
        return $request->validate([
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'origin_city_id' => ['required', 'exists:cities,id'],
            'destination_city_id' => ['required', 'exists:cities,id', 'different:origin_city_id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'rate_type' => ['required', Rule::in(['per_piece', 'per_kg', 'per_ton', 'per_bag', 'per_box', 'per_trip', 'fixed'])],
            'rate_amount' => ['required', 'numeric', 'min:0'],
            'minimum_charge' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function formOptions(): array
    {
        return [
            'vendors' => Vendor::active()->orderBy('vendor_name')->get(),
            'cities' => City::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('product_name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
        ];
    }
}
