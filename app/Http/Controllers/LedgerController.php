<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use App\Models\Transporter;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function vendors(Request $request): View
    {
        $vendors = Vendor::orderBy('vendor_name')->get();
        $selectedVendor = $request->query('vendor_id')
            ? Vendor::find($request->query('vendor_id'))
            : null;

        $entries = collect();
        $totals = ['debit' => '0.00', 'credit' => '0.00', 'closing' => '0.00'];

        if ($selectedVendor) {
            $query = LedgerEntry::where('account_type', 'vendor')
                ->where('account_id', $selectedVendor->id)
                ->orderBy('entry_date')
                ->orderBy('id');

            if ($from = $request->query('from_date')) {
                $query->whereDate('entry_date', '>=', $from);
            }
            if ($to = $request->query('to_date')) {
                $query->whereDate('entry_date', '<=', $to);
            }

            $entries = $query->get();
            $totals['debit'] = bcadd((string) $entries->sum('debit'), '0', 2);
            $totals['credit'] = bcadd((string) $entries->sum('credit'), '0', 2);
            $totals['closing'] = $selectedVendor->outstanding_balance;
        }

        return view('ledgers.vendors', compact('vendors', 'selectedVendor', 'entries', 'totals'));
    }

    public function transporters(Request $request): View
    {
        $transporters = Transporter::orderBy('transporter_name')->get();
        $selectedTransporter = $request->query('transporter_id')
            ? Transporter::find($request->query('transporter_id'))
            : null;

        $entries = collect();
        $totals = ['debit' => '0.00', 'credit' => '0.00', 'closing' => '0.00'];

        if ($selectedTransporter) {
            $query = LedgerEntry::where('account_type', 'transporter')
                ->where('account_id', $selectedTransporter->id)
                ->orderBy('entry_date')
                ->orderBy('id');

            if ($from = $request->query('from_date')) {
                $query->whereDate('entry_date', '>=', $from);
            }
            if ($to = $request->query('to_date')) {
                $query->whereDate('entry_date', '<=', $to);
            }

            $entries = $query->get();
            $totals['debit'] = bcadd((string) $entries->sum('debit'), '0', 2);
            $totals['credit'] = bcadd((string) $entries->sum('credit'), '0', 2);
            $totals['closing'] = $selectedTransporter->outstanding_balance;
        }

        return view('ledgers.transporters', compact('transporters', 'selectedTransporter', 'entries', 'totals'));
    }
}
