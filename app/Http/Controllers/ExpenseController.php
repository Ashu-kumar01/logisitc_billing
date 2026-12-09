<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Dispatch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\AuditService;
use App\Services\SequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Expense::with(['category', 'booking', 'dispatch', 'creator'])
            ->latest('expense_date')
            ->latest('id');

        if ($catId = $request->query('expense_category_id')) {
            $query->where('expense_category_id', $catId);
        }
        if ($from = $request->query('from_date')) {
            $query->whereDate('expense_date', '>=', $from);
        }
        if ($to = $request->query('to_date')) {
            $query->whereDate('expense_date', '<=', $to);
        }

        return view('expenses.index', [
            'expenses' => $query->paginate(15)->withQueryString(),
            'categories' => ExpenseCategory::active()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('expenses.create', [
            'categories' => ExpenseCategory::active()->orderBy('name')->get(),
            'bookings' => Booking::where('status', '!=', 'cancelled')->latest('booking_date')->take(100)->get(),
            'dispatches' => Dispatch::where('status', '!=', 'cancelled')->latest('dispatch_date')->take(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'dispatch_id' => ['nullable', 'exists:dispatches,id'],
            'payment_mode' => ['required', 'in:cash,upi,bank_transfer,cheque,other'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $path = $request->hasFile('attachment')
                ? $request->file('attachment')->store('expenses', 'public')
                : null;

            $bookingId = $validated['booking_id'] ?? null;
            if (! $bookingId && ! empty($validated['dispatch_id'])) {
                $bookingId = Dispatch::find($validated['dispatch_id'])?->booking_id;
            }

            $expense = Expense::create([
                'expense_number' => SequenceService::next('expenses', 'expense_number', 'EXP-', 4),
                'expense_category_id' => $validated['expense_category_id'],
                'expense_date' => $validated['expense_date'],
                'amount' => bcadd((string) $validated['amount'], '0', 2),
                'booking_id' => $bookingId,
                'dispatch_id' => $validated['dispatch_id'] ?? null,
                'payment_mode' => $validated['payment_mode'],
                'reference_number' => $validated['reference_number'] ?? null,
                'description' => $validated['description'] ?? null,
                'attachment_path' => $path,
                'created_by' => Auth::id(),
            ]);

            if ($bookingId) {
                $this->syncBookingAllocatedExpenses($bookingId);
            }

            AuditService::log('expense_created', $expense, null, $expense->toArray(), "Recorded expense {$expense->expense_number} of ₹{$expense->amount}");
        });

        return redirect()->route('expenses.index')->with('success', 'Operational expense recorded.');
    }

    public function show(Expense $expense): View
    {
        $expense->load(['category', 'booking', 'dispatch', 'creator']);

        return view('expenses.show', compact('expense'));
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.edit', [
            'expense' => $expense,
            'categories' => ExpenseCategory::active()->orderBy('name')->get(),
            'bookings' => Booking::where('status', '!=', 'cancelled')->latest('booking_date')->take(100)->get(),
            'dispatches' => Dispatch::where('status', '!=', 'cancelled')->latest('dispatch_date')->take(100)->get(),
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'dispatch_id' => ['nullable', 'exists:dispatches,id'],
            'payment_mode' => ['required', 'in:cash,upi,bank_transfer,cheque,other'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($expense, $validated) {
            $oldBookingId = $expense->booking_id;
            $newBookingId = $validated['booking_id'] ?? null;
            if (! $newBookingId && ! empty($validated['dispatch_id'])) {
                $newBookingId = Dispatch::find($validated['dispatch_id'])?->booking_id;
            }

            $old = $expense->toArray();
            $expense->update([
                'expense_category_id' => $validated['expense_category_id'],
                'expense_date' => $validated['expense_date'],
                'amount' => bcadd((string) $validated['amount'], '0', 2),
                'booking_id' => $newBookingId,
                'dispatch_id' => $validated['dispatch_id'] ?? null,
                'payment_mode' => $validated['payment_mode'],
                'reference_number' => $validated['reference_number'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            if ($oldBookingId) {
                $this->syncBookingAllocatedExpenses($oldBookingId);
            }
            if ($newBookingId && $newBookingId !== $oldBookingId) {
                $this->syncBookingAllocatedExpenses($newBookingId);
            }

            AuditService::log('expense_updated', $expense, $old, $expense->fresh()->toArray(), "Updated expense {$expense->expense_number}");
        });

        return redirect()->route('expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        DB::transaction(function () use ($expense) {
            $bookingId = $expense->booking_id;
            $expense->delete();
            if ($bookingId) {
                $this->syncBookingAllocatedExpenses($bookingId);
            }
            AuditService::log('expense_deleted', $expense, null, null, "Deleted expense {$expense->expense_number}");
        });

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }

    private function syncBookingAllocatedExpenses(int $bookingId): void
    {
        $sum = (string) Expense::where('booking_id', $bookingId)->sum('amount');
        Booking::where('id', $bookingId)->update(['allocated_expenses' => bcadd($sum, '0', 2)]);
    }
}
