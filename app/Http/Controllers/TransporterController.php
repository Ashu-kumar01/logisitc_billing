<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Transporter;
use App\Services\AuditService;
use App\Services\SequenceService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransporterController extends Controller
{
    public function index(Request $request): View
    {
        $query = Transporter::with('city')->withCount('vehicles')->orderBy('transporter_name');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('transporter_name', 'like', "%{$search}%")
                    ->orWhere('transporter_code', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('transporters.index', [
            'transporters' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('transporters.create', [
            'cities' => City::with('state')->active()->orderBy('name')->get(),
            'nextCode' => SequenceService::next('transporters', 'transporter_code', 'TRN-', 4),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transporter_code' => ['nullable', 'string', 'max:30', Rule::unique('transporters', 'transporter_code')->where('company_id', TenantContext::id())],
            'transporter_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:25'],
            'alternate_mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', Rule::in(['credit', 'debit'])],
            'payment_terms' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['transporter_code'] = $validated['transporter_code'] ?: SequenceService::next('transporters', 'transporter_code', 'TRN-', 4);
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        $transporter = Transporter::create($validated);
        AuditService::log('transporter_created', $transporter, null, $transporter->toArray(), "Created transporter {$transporter->transporter_name}");

        return redirect()->route('transporters.show', $transporter)->with('success', "Transporter {$transporter->transporter_name} created.");
    }

    public function show(Transporter $transporter): View
    {
        $transporter->load(['city', 'vehicles']);
        $dispatches = $transporter->dispatches()->with(['booking', 'destination.destinationCity'])->latest('dispatch_date')->paginate(10, ['*'], 'disp_page');
        $payments = $transporter->payments()->with('transporterExpense.dispatch')->latest('payment_date')->paginate(10, ['*'], 'pay_page');

        return view('transporters.show', compact('transporter', 'dispatches', 'payments'));
    }

    public function edit(Transporter $transporter): View
    {
        return view('transporters.edit', [
            'transporter' => $transporter,
            'cities' => City::with('state')->active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Transporter $transporter): RedirectResponse
    {
        $validated = $request->validate([
            'transporter_code' => ['required', 'string', 'max:30', Rule::unique('transporters', 'transporter_code')->where('company_id', TenantContext::id())->ignore($transporter->id)],
            'transporter_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:25'],
            'alternate_mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', Rule::in(['credit', 'debit'])],
            'payment_terms' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $transporter->update($validated);

        return redirect()->route('transporters.show', $transporter)->with('success', 'Transporter updated.');
    }

    public function destroy(Transporter $transporter): RedirectResponse
    {
        if ($transporter->dispatches()->exists() || $transporter->payments()->exists()) {
            return back()->with('error', 'Cannot delete transporter with existing dispatches or payments. Set status to Inactive instead.');
        }

        $transporter->delete();

        return redirect()->route('transporters.index')->with('success', 'Transporter deleted.');
    }
}
