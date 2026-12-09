<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::orderBy('group')->orderBy('id')->get()->pluck('value', 'key');

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'company_tagline' => ['nullable', 'string', 'max:200'],
            'company_address' => ['required', 'string', 'max:500'],
            'company_phone' => ['required', 'string', 'max:100'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'company_gstin' => ['nullable', 'string', 'max:30'],
            'gst_enabled' => ['nullable', 'boolean'],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'booking_terms' => ['nullable', 'string', 'max:2000'],
            'authorized_signatory' => ['nullable', 'string', 'max:120'],
            'company_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        if ($request->boolean('gst_enabled') && empty(trim((string) ($validated['company_gstin'] ?? '')))) {
            return back()->withInput()->withErrors([
                'company_gstin' => 'Company GSTIN is required before enabling GST Tax Invoicing.',
            ]);
        }

        $keys = [
            'company_name' => ['company', 'string'],
            'company_tagline' => ['company', 'string'],
            'company_address' => ['company', 'string'],
            'company_phone' => ['company', 'string'],
            'company_email' => ['company', 'string'],
            'company_gstin' => ['tax', 'string'],
            'gst_rate' => ['tax', 'string'],
            'booking_terms' => ['billing', 'string'],
            'authorized_signatory' => ['billing', 'string'],
        ];

        foreach ($keys as $key => [$group, $type]) {
            Setting::setValue($key, $validated[$key] ?? '', $group, $type);
        }

        Setting::setValue('gst_enabled', $request->boolean('gst_enabled') ? '1' : '0', 'tax', 'boolean');

        if ($request->hasFile('company_logo')) {
            $path = $request->file('company_logo')->store('company', 'public');
            Setting::setValue('company_logo', $path, 'company', 'string', 'Company Logo');
        }

        AuditService::log('settings_updated', null, null, ['gst_enabled' => $request->boolean('gst_enabled')], 'Updated ERP company & tax settings');

        return back()->with('success', 'System & company settings saved successfully.');
    }
}
