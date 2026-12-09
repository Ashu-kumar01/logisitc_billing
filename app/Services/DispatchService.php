<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDestination;
use App\Models\BookingItem;
use App\Models\Dispatch;
use App\Models\DispatchItem;
use App\Models\TransporterExpense;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchService
{
    public function __construct(private readonly LedgerService $ledgerService) {}

    public function createDispatch(array $data, ?User $actor = null): Dispatch
    {
        $user = $actor ?? Auth::user();

        return DB::transaction(function () use ($data, $user) {
            $booking = Booking::where('id', $data['booking_id'])->lockForUpdate()->firstOrFail();
            $companyId = \App\Support\TenantContext::id() ?? $user?->company_id ?? $booking->company_id;
            $prevTenant = \App\Support\TenantContext::id();
            if ($companyId && $prevTenant === null) {
                \App\Support\TenantContext::setCompanyId($companyId);
            }

            try {
            if ($booking->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'booking_id' => 'Cannot dispatch a cancelled booking.',
                ]);
            }

            $destination = BookingDestination::where('id', $data['booking_destination_id'])
                ->where('booking_id', $booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $dispatchNumber = SequenceService::next('dispatches', 'dispatch_number', 'DSP-', 4);

            $dispatch = Dispatch::create([
                'company_id' => $companyId,
                'dispatch_number' => $dispatchNumber,
                'booking_id' => $booking->id,
                'booking_destination_id' => $destination->id,
                'transporter_id' => $data['transporter_id'],
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'driver_name' => $data['driver_name'] ?? null,
                'driver_mobile' => $data['driver_mobile'] ?? null,
                'dispatch_date' => $data['dispatch_date'],
                'lr_number' => $data['lr_number'] ?? null,
                'eway_bill_number' => $data['eway_bill_number'] ?? null,
                'actual_transport_cost' => '0.00',
                'status' => $data['status'] ?? 'dispatched',
                'dispatched_by' => $user?->id ?? $data['dispatched_by'],
                'notes' => $data['notes'] ?? null,
            ]);

            $totalLineCost = '0.00';
            $dispatchedLineCount = 0;

            foreach ($data['items'] as $idx => $itemRow) {
                $qty = bcadd((string) ($itemRow['dispatched_quantity'] ?? '0'), '0', 3);
                if (bccomp($qty, '0.000', 3) <= 0) {
                    continue;
                }

                $bookingItem = BookingItem::where('id', $itemRow['booking_item_id'])
                    ->where('booking_destination_id', $destination->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $remaining = bcsub((string) $bookingItem->quantity, (string) $bookingItem->dispatched_quantity, 3);
                if (bccomp($qty, $remaining, 3) > 0) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.dispatched_quantity" => "Dispatch quantity ({$qty}) exceeds remaining available quantity ({$remaining}) for {$bookingItem->product->product_name}.",
                    ]);
                }

                $lineCost = isset($itemRow['line_transport_cost']) && $itemRow['line_transport_cost'] !== ''
                    ? bcadd((string) $itemRow['line_transport_cost'], '0', 2)
                    : $this->estimateProportionalCost($bookingItem, $qty);

                $unitCost = bccomp($qty, '0.000', 3) > 0
                    ? bcdiv($lineCost, $qty, 2)
                    : '0.00';

                DispatchItem::create([
                    'dispatch_id' => $dispatch->id,
                    'booking_item_id' => $bookingItem->id,
                    'dispatched_quantity' => $qty,
                    'unit_transport_cost' => $unitCost,
                    'line_transport_cost' => $lineCost,
                ]);

                $bookingItem->update([
                    'dispatched_quantity' => bcadd((string) $bookingItem->dispatched_quantity, $qty, 3),
                ]);

                $totalLineCost = bcadd($totalLineCost, $lineCost, 2);
                $dispatchedLineCount++;
            }

            if ($dispatchedLineCount === 0) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item with dispatch quantity greater than zero is required.',
                ]);
            }

            $actualTransportCost = isset($data['actual_transport_cost']) && $data['actual_transport_cost'] !== '' && $data['actual_transport_cost'] !== null
                ? bcadd((string) $data['actual_transport_cost'], '0', 2)
                : $totalLineCost;

            $dispatch->update(['actual_transport_cost' => $actualTransportCost]);

            // Create TransporterExpense liability & post to Transporter Ledger
            $loading = bcadd((string) ($data['loading_charges'] ?? '0'), '0', 2);
            $unloading = bcadd((string) ($data['unloading_charges'] ?? '0'), '0', 2);
            $additional = bcadd((string) ($data['additional_charges'] ?? '0'), '0', 2);
            $totalLiability = bcadd($actualTransportCost, bcadd($loading, bcadd($unloading, $additional, 2), 2), 2);

            $expense = TransporterExpense::create([
                'company_id' => $companyId,
                'transporter_id' => $dispatch->transporter_id,
                'dispatch_id' => $dispatch->id,
                'transport_amount' => $actualTransportCost,
                'loading_charges' => $loading,
                'unloading_charges' => $unloading,
                'additional_charges' => $additional,
                'total_amount' => $totalLiability,
                'paid_amount' => '0.00',
                'balance_amount' => $totalLiability,
                'expense_date' => $dispatch->dispatch_date,
                'status' => 'unpaid',
                'remarks' => "Auto-generated from Dispatch {$dispatch->dispatch_number}",
                'created_by' => $user?->id ?? $dispatch->dispatched_by,
            ]);

            if (bccomp($totalLiability, '0.00', 2) > 0) {
                $this->ledgerService->postTransporterEntry(
                    $dispatch->transporter_id,
                    $data['dispatch_date'],
                    'transporter_expense',
                    $expense->id,
                    $dispatch->dispatch_number,
                    "Freight liability for Dispatch {$dispatch->dispatch_number} (Booking {$booking->booking_number})",
                    '0.00',
                    $totalLiability,
                    $user?->id
                );
            }

            $this->recalculateBookingDispatchState($booking, $destination);

            AuditService::log(
                'dispatch_created',
                $dispatch,
                null,
                $dispatch->fresh()->toArray(),
                "Created dispatch {$dispatch->dispatch_number} for Booking {$booking->booking_number}",
                $user?->id
            );

            return $dispatch->fresh(['booking', 'destination.destinationCity', 'transporter', 'vehicle', 'items.bookingItem.product', 'transporterExpense']);
            } finally {
                \App\Support\TenantContext::setCompanyId($prevTenant);
            }
        });
    }

    public function recalculateBookingDispatchState(Booking $booking, ?BookingDestination $destination = null): void
    {
        if ($destination) {
            $destItems = $destination->items()->get();
            $allDispatched = $destItems->every(fn ($i) => bccomp((string) $i->dispatched_quantity, (string) $i->quantity, 3) >= 0);
            $anyDispatched = $destItems->some(fn ($i) => bccomp((string) $i->dispatched_quantity, '0.000', 3) > 0);
            if ($allDispatched) {
                $destination->update(['status' => 'dispatched']);
            } elseif ($anyDispatched) {
                $destination->update(['status' => 'partially_dispatched']);
            }
        }

        $allItems = $booking->items()->get();
        $allDispatched = $allItems->every(fn ($i) => bccomp((string) $i->dispatched_quantity, (string) $i->quantity, 3) >= 0);
        $anyDispatched = $allItems->some(fn ($i) => bccomp((string) $i->dispatched_quantity, '0.000', 3) > 0);

        $actualTransporterTotal = (string) TransporterExpense::whereHas('dispatch', function ($q) use ($booking) {
            $q->where('booking_id', $booking->id)->where('status', '!=', 'cancelled');
        })->sum('total_amount');

        $newStatus = $booking->status;
        if ($allDispatched) {
            $newStatus = 'dispatched';
        } elseif ($anyDispatched) {
            $newStatus = 'partially_dispatched';
        }

        $booking->update([
            'status' => $newStatus,
            'actual_transporter_cost' => bcadd($actualTransporterTotal, '0', 2),
        ]);
    }

    private function estimateProportionalCost(BookingItem $item, string $dispatchQty): string
    {
        if (bccomp((string) $item->quantity, '0.000', 3) <= 0) {
            return '0.00';
        }

        if (in_array($item->transporter_rate_type, ['per_trip', 'fixed'], true)) {
            return bccomp((string) $item->dispatched_quantity, '0.000', 3) === 0
                ? (string) $item->transporter_cost
                : '0.00';
        }

        $ratio = bcdiv($dispatchQty, (string) $item->quantity, 6);

        return bcmul((string) $item->transporter_cost, $ratio, 2);
    }
}
