<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Product;
use App\Models\Transporter;
use App\Models\TransporterRate;
use App\Models\Unit;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransporterRateController extends Controller
{
    public function index(Request $request): View
    {
        $query = TransporterRate::with(['transporter', 'originCity', 'destinationCity', 'product', 'unit'])
            ->latest('id');

        if ($origin = $request->query('origin_city_id')) {
            $query->where('origin_city_id', $origin);
        }
        if ($dest = $request->query('destination_city_id')) {
            $query->where('destination_city_id', $dest);
        }
        if ($transporterId = $request->query('transporter_id')) {
            $query->where('transporter_id', $transporterId);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('transporter_rates.index', [
            'rates' => $query->paginate(15)->withQueryString(),
            'cities' => City::active()->orderBy('name')->get(),
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('transporter_rates.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRate($request);
        $rate = TransporterRate::create($validated);
        AuditService::log('transporter_rate_created', $rate, null, $rate->toArray(), 'Created transporter rate');

        return redirect()->route('transporter-rates.index')->with('success', 'Transporter rate added successfully.');
    }

    public function show(TransporterRate $transporterRate): View
    {
        $transporterRate->load(['transporter', 'originCity', 'destinationCity', 'product', 'unit']);

        return view('transporter_rates.show', ['rate' => $transporterRate]);
    }

    public function edit(TransporterRate $transporterRate): View
    {
        return view('transporter_rates.edit', array_merge(['rate' => $transporterRate], $this->formOptions()));
    }

    public function update(Request $request, TransporterRate $transporterRate): RedirectResponse
    {
        $validated = $this->validateRate($request);
        $old = $transporterRate->toArray();
        $transporterRate->update($validated);
        AuditService::log('transporter_rate_updated', $transporterRate, $old, $transporterRate->fresh()->toArray(), 'Updated transporter rate');

        return redirect()->route('transporter-rates.index')->with('success', 'Transporter rate updated.');
    }

    public function destroy(TransporterRate $transporterRate): RedirectResponse
    {
        $transporterRate->delete();

        return redirect()->route('transporter-rates.index')->with('success', 'Transporter rate deleted.');
    }

    private function validateRate(Request $request): array
    {
        return $request->validate([
            'transporter_id' => ['nullable', 'exists:transporters,id'],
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
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
            'cities' => City::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('product_name')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
        ];
    }
}
