<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Company;
use App\Models\CompanyBackup;
use App\Models\Delivery;
use App\Models\Dispatch;
use App\Models\Expense;
use App\Models\LedgerEntry;
use App\Models\Location;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transporter;
use App\Models\TransporterExpense;
use App\Models\TransporterPayment;
use App\Models\TransporterRate;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Vendor;
use App\Models\VendorRate;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CompanyBackupService
{
    public function createBackup(Company $company, ?User $actor = null): CompanyBackup
    {
        $prevId = TenantContext::id();
        TenantContext::setCompanyId($company->id);

        try {
            $snapshot = [
                'meta' => [
                    'company_code' => $company->company_code,
                    'company_name' => $company->name,
                    'exported_at' => now()->toIso8601String(),
                ],
                'company' => $company->toArray(),
                'settings' => Setting::where('company_id', $company->id)->get()->toArray(),
                'users' => User::where('company_id', $company->id)->get()->toArray(),
                'locations' => Location::all()->toArray(),
                'vendors' => Vendor::all()->toArray(),
                'products' => Product::all()->toArray(),
                'transporters' => Transporter::all()->toArray(),
                'vehicles' => Vehicle::all()->toArray(),
                'vendor_rates' => VendorRate::all()->toArray(),
                'transporter_rates' => TransporterRate::all()->toArray(),
                'bookings' => Booking::with(['destinations', 'items', 'charges'])->get()->toArray(),
                'booking_payments' => BookingPayment::all()->toArray(),
                'dispatches' => Dispatch::with('items')->get()->toArray(),
                'deliveries' => Delivery::with('items')->get()->toArray(),
                'transporter_expenses' => TransporterExpense::all()->toArray(),
                'transporter_payments' => TransporterPayment::all()->toArray(),
                'expenses' => Expense::all()->toArray(),
                'ledger_entries' => LedgerEntry::all()->toArray(),
            ];

            $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $fileName = "{$company->company_code}-backup-".now()->format('Ymd-His').'.json';
            $path = "backups/company_{$company->id}/{$fileName}";

            Storage::disk('local')->put($path, $json);
            $size = Storage::disk('local')->size($path);

            $backup = CompanyBackup::create([
                'company_id' => $company->id,
                'file_name' => $fileName,
                'file_path' => $path,
                'file_size' => $size,
                'created_by' => $actor?->id ?? Auth::id(),
            ]);

            $company->update(['last_backup_at' => now()]);
            AuditService::log('company_backup_created', $company, null, ['file_name' => $fileName], "Created isolated tenant backup {$fileName}");

            return $backup;
        } finally {
            TenantContext::setCompanyId($prevId);
        }
    }
}
