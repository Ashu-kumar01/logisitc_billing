<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Document;
use App\Models\State;
use App\Models\Vendor;
use App\Services\AuditService;
use App\Services\SequenceService;
use App\Services\VendorStatementService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Vendor::with(['city', 'state'])->orderBy('vendor_name');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('vendor_name', 'like', "%{$search}%")
                    ->orWhere('vendor_code', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('gst_number', 'like', "%{$search}%");
            });
        }

        if ($cityId = $request->query('city_id')) {
            $query->where('city_id', $cityId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('vendors.index', [
            'vendors' => $query->paginate(15)->withQueryString(),
            'cities' => City::active()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('vendors.create', [
            'states' => State::active()->orderBy('name')->get(),
            'cities' => City::with('state')->active()->orderBy('name')->get(),
            'nextCode' => SequenceService::next('vendors', 'vendor_code', 'VND-', 4),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_code' => ['nullable', 'string', 'max:30', Rule::unique('vendors', 'vendor_code')->where('company_id', TenantContext::id())],
            'vendor_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'mobile' => ['required', 'string', 'max:25'],
            'alternate_mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'state_id' => ['nullable', 'exists:states,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pin_code' => ['nullable', 'string', 'max:15'],
            'full_address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', Rule::in(['debit', 'credit'])],
            'payment_terms' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['vendor_code'] = $validated['vendor_code'] ?: SequenceService::next('vendors', 'vendor_code', 'VND-', 4);
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        $vendor = Vendor::create($validated);
        AuditService::log('vendor_created', $vendor, null, $vendor->toArray(), "Created vendor {$vendor->vendor_name} ({$vendor->vendor_code})");

        return redirect()->route('vendors.show', $vendor)->with('success', "Vendor {$vendor->vendor_name} created.");
    }

    public function show(Vendor $vendor): View
    {
        $vendor->load(['state', 'city', 'documents.uploader']);
        $bookings = $vendor->bookings()->with('pickupCity', 'destinations.destinationCity')->latest('booking_date')->paginate(10, ['*'], 'bookings_page');
        $payments = $vendor->payments()->with('booking')->latest('payment_date')->paginate(10, ['*'], 'payments_page');

        return view('vendors.show', compact('vendor', 'bookings', 'payments'));
    }

    public function edit(Vendor $vendor): View
    {
        return view('vendors.edit', [
            'vendor' => $vendor,
            'states' => State::active()->orderBy('name')->get(),
            'cities' => City::with('state')->active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_code' => ['required', 'string', 'max:30', Rule::unique('vendors', 'vendor_code')->where('company_id', TenantContext::id())->ignore($vendor->id)],
            'vendor_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'mobile' => ['required', 'string', 'max:25'],
            'alternate_mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'state_id' => ['nullable', 'exists:states,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pin_code' => ['nullable', 'string', 'max:15'],
            'full_address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['required', Rule::in(['debit', 'credit'])],
            'payment_terms' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $vendor->toArray();
        $vendor->update($validated);
        AuditService::log('vendor_updated', $vendor, $old, $vendor->fresh()->toArray(), "Updated vendor {$vendor->vendor_name}");

        return redirect()->route('vendors.show', $vendor)->with('success', "Vendor {$vendor->vendor_name} updated.");
    }

    public function uploadDocument(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'document_type' => ['required', 'string', 'max:60'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120'],
        ]);

        $file = $request->file('file');
        $path = $file->store("documents/vendors/{$vendor->id}", 'public');

        $vendor->documents()->create([
            'title' => $validated['title'],
            'document_type' => $validated['document_type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
        ]);

        return back()->with('success', 'Vendor document uploaded successfully.');
    }

    public function deleteDocument(Vendor $vendor, Document $document): RedirectResponse
    {
        if ($document->documentable_id === $vendor->id && $document->documentable_type === Vendor::class) {
            Storage::disk('public')->delete($document->file_path);
            $document->delete();
        }

        return back()->with('success', 'Document removed.');
    }

    public function destroy(Vendor $vendor): RedirectResponse
    {
        if ($vendor->bookings()->exists() || $vendor->payments()->exists()) {
            return back()->with('error', 'Cannot delete vendor with existing bookings or payment history. Set status to Inactive instead.');
        }

        $vendor->delete();
        AuditService::log('vendor_deleted', $vendor, null, null, "Deleted vendor {$vendor->vendor_name}");

        return redirect()->route('vendors.index')->with('success', 'Vendor deleted.');
    }

    public function statementPdf(Request $request, Vendor $vendor, VendorStatementService $statementService)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $fromDate = $validated['from_date'] ?? null;
        $toDate = $validated['to_date'] ?? null;

        $pdf = $statementService->generatePdf($vendor, $fromDate, $toDate);
        $fileName = "{$vendor->vendor_code}-statement-".($fromDate ?: 'all').'-to-'.($toDate ?: now()->toDateString()).'.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }
}
