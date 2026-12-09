<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Location;
use App\Models\State;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Location::with('city.state')->orderBy('location_name');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('location_name', 'like', "%{$search}%")
                    ->orWhere('pin_code', 'like', "%{$search}%")
                    ->orWhere('full_address', 'like', "%{$search}%");
            });
        }

        if ($cityId = $request->query('city_id')) {
            $query->where('city_id', $cityId);
        }

        if ($type = $request->query('location_type')) {
            $query->where('location_type', $type);
        }

        return view('locations.index', [
            'locations' => $query->paginate(15)->withQueryString(),
            'cities' => City::with('state')->orderBy('name')->get(),
            'states' => State::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('locations.create', [
            'cities' => City::with('state')->active()->orderBy('name')->get(),
            'states' => State::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['required', 'exists:cities,id'],
            'location_name' => ['required', 'string', 'max:150'],
            'pin_code' => ['nullable', 'string', 'max:15'],
            'full_address' => ['required', 'string', 'max:1000'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_number' => ['nullable', 'string', 'max:25'],
            'location_type' => ['required', Rule::in(['pickup', 'delivery', 'warehouse', 'both'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        Location::create($validated);

        return redirect()->route('locations.index')->with('success', 'Location created successfully.');
    }

    public function show(Location $location): View
    {
        $location->load('city.state');

        return view('locations.show', compact('location'));
    }

    public function edit(Location $location): View
    {
        return view('locations.edit', [
            'location' => $location,
            'cities' => City::with('state')->active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'city_id' => ['required', 'exists:cities,id'],
            'location_name' => ['required', 'string', 'max:150'],
            'pin_code' => ['nullable', 'string', 'max:15'],
            'full_address' => ['required', 'string', 'max:1000'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'contact_number' => ['nullable', 'string', 'max:25'],
            'location_type' => ['required', Rule::in(['pickup', 'delivery', 'warehouse', 'both'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $location->update($validated);

        return redirect()->route('locations.index')->with('success', 'Location updated.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }

    public function storeCity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'state_id' => ['required', 'exists:states,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:15'],
        ]);

        City::firstOrCreate(
            ['state_id' => $validated['state_id'], 'name' => $validated['name']],
            ['code' => strtoupper($validated['code'] ?? substr($validated['name'], 0, 3)), 'is_active' => true]
        );

        return back()->with('success', "City {$validated['name']} added.");
    }
}
