<?php

namespace App\Http\Controllers;

use App\Models\Transporter;
use App\Models\Vehicle;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Vehicle::with('transporter')->orderBy('vehicle_number');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('vehicle_number', 'like', "%{$search}%")
                    ->orWhere('vehicle_type', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%");
            });
        }

        if ($transporterId = $request->query('transporter_id')) {
            $query->where('transporter_id', $transporterId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('vehicles.index', [
            'vehicles' => $query->paginate(15)->withQueryString(),
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('vehicles.create', [
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transporter_id' => ['required', 'exists:transporters,id'],
            'vehicle_number' => ['required', 'string', 'max:40', Rule::unique('vehicles', 'vehicle_number')->where('company_id', TenantContext::id())],
            'vehicle_type' => ['required', 'string', 'max:80'],
            'vehicle_capacity' => ['nullable', 'string', 'max:60'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_mobile' => ['nullable', 'string', 'max:25'],
            'registration_details' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive', 'maintenance'])],
        ]);

        $validated['vehicle_number'] = strtoupper($validated['vehicle_number']);
        Vehicle::create($validated);

        return redirect()->route('vehicles.index')->with('success', 'Vehicle added successfully.');
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load(['transporter', 'dispatches.booking']);

        return view('vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('vehicles.edit', [
            'vehicle' => $vehicle,
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
        ]);
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'transporter_id' => ['required', 'exists:transporters,id'],
            'vehicle_number' => ['required', 'string', 'max:40', Rule::unique('vehicles', 'vehicle_number')->where('company_id', TenantContext::id())->ignore($vehicle->id)],
            'vehicle_type' => ['required', 'string', 'max:80'],
            'vehicle_capacity' => ['nullable', 'string', 'max:60'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_mobile' => ['nullable', 'string', 'max:25'],
            'registration_details' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive', 'maintenance'])],
        ]);

        $validated['vehicle_number'] = strtoupper($validated['vehicle_number']);
        $vehicle->update($validated);

        return redirect()->route('vehicles.index')->with('success', 'Vehicle updated.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->dispatches()->exists()) {
            return back()->with('error', 'Cannot delete vehicle with dispatch history. Mark Inactive instead.');
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted.');
    }
}
