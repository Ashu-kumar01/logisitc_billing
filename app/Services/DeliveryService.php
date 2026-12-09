<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\Dispatch;
use App\Models\DispatchItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    public function recordDelivery(array $data, ?User $actor = null): Delivery
    {
        $user = $actor ?? Auth::user();

        return DB::transaction(function () use ($data, $user) {
            $dispatch = Dispatch::where('id', $data['dispatch_id'])->lockForUpdate()->firstOrFail();
            $companyId = \App\Support\TenantContext::id() ?? $user?->company_id ?? $dispatch->company_id;
            $prevTenant = \App\Support\TenantContext::id();
            if ($companyId && $prevTenant === null) {
                \App\Support\TenantContext::setCompanyId($companyId);
            }

            try {
            if ($dispatch->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'dispatch_id' => 'Cannot record delivery for a cancelled dispatch.',
                ]);
            }

            $deliveryNumber = SequenceService::next('deliveries', 'delivery_number', 'DLV-', 4);

            $delivery = Delivery::create([
                'company_id' => $companyId,
                'delivery_number' => $deliveryNumber,
                'dispatch_id' => $dispatch->id,
                'delivery_date' => $data['delivery_date'],
                'receiver_name' => $data['receiver_name'],
                'receiver_mobile' => $data['receiver_mobile'] ?? null,
                'delivery_status' => $data['delivery_status'],
                'pod_path' => $data['pod_path'] ?? null,
                'signature_path' => $data['signature_path'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'recorded_by' => $user?->id ?? $data['recorded_by'],
            ]);

            $totalAccounted = '0.000';
            foreach ($data['items'] as $idx => $itemRow) {
                $deliveredQty = bcadd((string) ($itemRow['delivered_quantity'] ?? '0'), '0', 3);
                $damagedQty = bcadd((string) ($itemRow['damaged_quantity'] ?? '0'), '0', 3);
                $returnedQty = bcadd((string) ($itemRow['returned_quantity'] ?? '0'), '0', 3);
                $sumQty = bcadd($deliveredQty, bcadd($damagedQty, $returnedQty, 3), 3);

                if (bccomp($sumQty, '0.000', 3) <= 0 && ! in_array($data['delivery_status'], ['failed_delivery', 'in_transit'], true)) {
                    continue;
                }

                $dispatchItem = DispatchItem::where('id', $itemRow['dispatch_item_id'])
                    ->where('dispatch_id', $dispatch->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $pending = bcsub((string) $dispatchItem->dispatched_quantity, (string) $dispatchItem->delivered_quantity, 3);
                if (bccomp($sumQty, $pending, 3) > 0) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.delivered_quantity" => "Delivery/return quantity ({$sumQty}) exceeds pending dispatched quantity ({$pending}).",
                    ]);
                }

                DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'dispatch_item_id' => $dispatchItem->id,
                    'delivered_quantity' => $deliveredQty,
                    'damaged_quantity' => $damagedQty,
                    'returned_quantity' => $returnedQty,
                    'remarks' => $itemRow['remarks'] ?? null,
                ]);

                if (bccomp($deliveredQty, '0.000', 3) > 0) {
                    $dispatchItem->update([
                        'delivered_quantity' => bcadd((string) $dispatchItem->delivered_quantity, $deliveredQty, 3),
                    ]);

                    $bookingItem = BookingItem::where('id', $dispatchItem->booking_item_id)->lockForUpdate()->first();
                    if ($bookingItem) {
                        $bookingItem->update([
                            'delivered_quantity' => bcadd((string) $bookingItem->delivered_quantity, $deliveredQty, 3),
                        ]);
                    }
                }

                $totalAccounted = bcadd($totalAccounted, $sumQty, 3);
            }

            if (bccomp($totalAccounted, '0.000', 3) <= 0 && ! in_array($data['delivery_status'], ['failed_delivery', 'in_transit'], true)) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must have delivered, damaged, or returned quantity greater than zero.',
                ]);
            }

            $this->syncStatusesAfterDelivery($dispatch, $data['delivery_status']);

            AuditService::log(
                'delivery_recorded',
                $delivery,
                null,
                $delivery->fresh()->toArray(),
                "Recorded delivery {$delivery->delivery_number} ({$delivery->delivery_status}) for Dispatch {$dispatch->dispatch_number}",
                $user?->id
            );

            return $delivery->fresh(['dispatch.booking', 'items.dispatchItem.bookingItem.product']);
            } finally {
                \App\Support\TenantContext::setCompanyId($prevTenant);
            }
        });
    }

    private function syncStatusesAfterDelivery(Dispatch $dispatch, string $reportedStatus): void
    {
        $dispatchItems = $dispatch->items()->get();
        $allDelivered = $dispatchItems->every(fn ($i) => bccomp((string) $i->delivered_quantity, (string) $i->dispatched_quantity, 3) >= 0);
        $anyDelivered = $dispatchItems->some(fn ($i) => bccomp((string) $i->delivered_quantity, '0.000', 3) > 0);

        $dispatchStatus = match (true) {
            $allDelivered => 'delivered',
            $anyDelivered => 'partially_delivered',
            default => $reportedStatus,
        };
        $dispatch->update(['status' => $dispatchStatus]);

        $destination = $dispatch->destination;
        if ($destination) {
            $destItems = $destination->items()->get();
            $destAll = $destItems->every(fn ($i) => bccomp((string) $i->delivered_quantity, (string) $i->quantity, 3) >= 0);
            $destAny = $destItems->some(fn ($i) => bccomp((string) $i->delivered_quantity, '0.000', 3) > 0);
            $destination->update([
                'status' => $destAll ? 'delivered' : ($destAny ? 'partially_delivered' : $dispatchStatus),
            ]);
        }

        $booking = Booking::where('id', $dispatch->booking_id)->lockForUpdate()->first();
        if ($booking) {
            $bkItems = $booking->items()->get();
            $bkAll = $bkItems->every(fn ($i) => bccomp((string) $i->delivered_quantity, (string) $i->quantity, 3) >= 0);
            $bkAny = $bkItems->some(fn ($i) => bccomp((string) $i->delivered_quantity, '0.000', 3) > 0);

            $booking->update([
                'status' => $bkAll ? 'delivered' : ($bkAny ? 'partially_delivered' : $dispatchStatus),
            ]);
        }
    }
}
