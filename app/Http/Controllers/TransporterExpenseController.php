<?php

namespace App\Http\Controllers;

use App\Models\Transporter;
use App\Models\TransporterExpense;
use App\Services\AuditService;
use App\Services\DispatchService;
use App\Services\LedgerService;
use App\Services\TransporterPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransporterExpenseController extends Controller
{
    public function __construct(
        private readonly TransporterPaymentService $tpPaymentService,
        private readonly LedgerService $ledgerService,
        private readonly DispatchService $dispatchService,
    ) {}

    public function index(Request $request): View
    {
        $query = TransporterExpense::with(['transporter', 'dispatch.booking', 'dispatch.destination.destinationCity'])
            ->latest('expense_date')
            ->latest('id');

        if ($transporterId = $request->query('transporter_id')) {
            $query->where('transporter_id', $transporterId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('transporter_expenses.index', [
            'expenses' => $query->paginate(15)->withQueryString(),
            'transporters' => Transporter::active()->orderBy('transporter_name')->get(),
        ]);
    }

    public function show(TransporterExpense $transporterExpense): View
    {
        $transporterExpense->load([
            'transporter',
            'dispatch.booking.vendor',
            'dispatch.destination.destinationCity',
            'payments.paidBy',
        ]);

        return view('transporter_expenses.show', [
            'expense' => $transporterExpense,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function update(Request $request, TransporterExpense $transporterExpense): RedirectResponse
    {
        $validated = $request->validate([
            'transport_amount' => ['required', 'numeric', 'min:0'],
            'loading_charges' => ['required', 'numeric', 'min:0'],
            'unloading_charges' => ['required', 'numeric', 'min:0'],
            'additional_charges' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($transporterExpense, $validated) {
            $locked = TransporterExpense::where('id', $transporterExpense->id)->lockForUpdate()->firstOrFail();
            $oldTotal = (string) $locked->total_amount;

            $newTotal = bcadd(
                (string) $validated['transport_amount'],
                bcadd((string) $validated['loading_charges'], bcadd((string) $validated['unloading_charges'], (string) $validated['additional_charges'], 2), 2),
                2
            );

            $newBalance = bcsub($newTotal, (string) $locked->paid_amount, 2);
            $status = bccomp($newBalance, '0.00', 2) <= 0 ? 'paid' : (bccomp((string) $locked->paid_amount, '0.00', 2) > 0 ? 'partial' : 'unpaid');

            $locked->update([
                'transport_amount' => bcadd((string) $validated['transport_amount'], '0', 2),
                'loading_charges' => bcadd((string) $validated['loading_charges'], '0', 2),
                'unloading_charges' => bcadd((string) $validated['unloading_charges'], '0', 2),
                'additional_charges' => bcadd((string) $validated['additional_charges'], '0', 2),
                'total_amount' => $newTotal,
                'balance_amount' => $newBalance,
                'status' => $status,
                'remarks' => $validated['remarks'] ?? $locked->remarks,
            ]);

            $locked->dispatch->update(['actual_transport_cost' => $locked->transport_amount]);
            $this->dispatchService->recalculateBookingDispatchState($locked->dispatch->booking);

            $diff = bcsub($newTotal, $oldTotal, 2);
            if (bccomp($diff, '0.00', 2) !== 0) {
                $isIncrease = bccomp($diff, '0.00', 2) > 0;
                $absDiff = ltrim($diff, '-');
                $this->ledgerService->postTransporterEntry(
                    $locked->transporter_id,
                    now()->toDateString(),
                    'adjustment',
                    $locked->id,
                    $locked->dispatch->dispatch_number,
                    "Freight charge adjustment for Dispatch {$locked->dispatch->dispatch_number}",
                    $isIncrease ? '0.00' : $absDiff,
                    $isIncrease ? $absDiff : '0.00',
                    Auth::id()
                );
            }

            AuditService::log('transporter_expense_updated', $locked, ['total_amount' => $oldTotal], ['total_amount' => $newTotal], "Updated transporter expense for {$locked->dispatch->dispatch_number}");
        });

        return back()->with('success', 'Transporter freight charges updated.');
    }

    public function storePayment(Request $request, TransporterExpense $transporterExpense): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', 'in:cash,upi,bank_transfer,cheque,other'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['transporter_id'] = $transporterExpense->transporter_id;
        $validated['transporter_expense_id'] = $transporterExpense->id;

        $payment = $this->tpPaymentService->recordPayment($validated, Auth::user());

        return back()->with('success', "Transporter payment {$payment->voucher_number} recorded.");
    }
}
