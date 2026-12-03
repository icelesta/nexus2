<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\ItemStock;
use App\Models\StoreRequest;
use App\Models\StoreRequestAudit;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StoreRequestReservationService
{
    /**
     * Reserve stock after the final Store Request approval.
     *
     * This method must run inside the approval transaction.
     */
    public function reserve(
        int $storeRequestId,
        int $approverId
    ): StoreRequest {

        return DB::transaction(function () use (
            $storeRequestId,
            $approverId
        ): StoreRequest {

            $storeRequest = StoreRequest::query()
                ->lockForUpdate()
                ->find($storeRequestId);

            if (! $storeRequest) {
                throw new RuntimeException(
                    "Store Request [{$storeRequestId}] not found."
                );
            }

            if (
                $storeRequest->status
                !== StoreRequest::STATUS_WAITING_APPROVAL
            ) {
                throw new RuntimeException(
                    "Store Request [{$storeRequest->sr_no}] "
                    . 'is not waiting for final approval.'
                );
            }

            $items = $storeRequest->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new RuntimeException(
                    "Store Request [{$storeRequest->sr_no}] has no items."
                );
            }

            if ($items->isEmpty()) {
                throw new RuntimeException(
                    "Store Request [{$storeRequest->sr_no}] has no items."
                );
            }

            /*
             * Defensive duplicate item validation.
             */
            $itemIds = $items->pluck('item_id');

            if ($itemIds->count() !== $itemIds->unique()->count()) {
                throw new RuntimeException(
                    "Store Request [{$storeRequest->sr_no}] "
                    . 'contains duplicate items and cannot be reserved.'
                );
            }

            /*
             * Lock stock rows in a consistent order.
             */
            $itemIds = $items
                ->pluck('item_id')
                ->unique()
                ->sort()
                ->values();

            /*
             * Lock stock rows in a consistent order.
             */
            $itemIds = $items
                ->pluck('item_id')
                ->unique()
                ->sort()
                ->values();

            $stocks = ItemStock::query()
                ->where(
                    'warehouse_id',
                    $storeRequest->warehouse_id
                )
                ->whereIn('item_id', $itemIds)
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('item_id');

            /*
             * Validate every requested item before changing any balance.
             */
            foreach ($items as $item) {

                $stock = $stocks->get(
                    $item->item_id
                );

                $available = $stock
                    ? (float) $stock->qty_available
                    : 0.0;

                $requested = (float) $item->request_qty;

                if ($requested <= 0) {
                    throw new RuntimeException(
                        "Invalid request quantity for item ID "
                        . "{$item->item_id}."
                    );
                }

                if ($available + 0.0000001 < $requested) {
                    throw new RuntimeException(
                        "Insufficient stock for item "
                        . "[{$item->item_id}] in warehouse "
                        . "[{$storeRequest->warehouse_id}]. "
                        . "Requested: {$requested}; "
                        . "Available: {$available}."
                    );
                }
            }

            /*
             * All items passed validation.
             * Apply reservation atomically.
             */
            foreach ($items as $item) {

                /** @var ItemStock $stock */
                $stock = $stocks->get(
                    $item->item_id
                );

                $oldReserved = (float) $stock->qty_reserved;
                $oldAvailable = (float) $stock->qty_available;

                $requestQty = (float) $item->request_qty;

                $newReserved = round(
                    $oldReserved + $requestQty,
                    4
                );

                $newAvailable = round(
                    (float) $stock->qty_on_hand - $newReserved,
                    4
                );

                if ($newAvailable < 0) {
                    throw new RuntimeException(
                        "Stock reservation would create a negative "
                        . "available balance for item [{$item->item_id}]."
                    );
                }

                $stock->update([
                    'qty_reserved' => $newReserved,
                    'qty_available' => $newAvailable,
                ]);

                StoreRequestAudit::create([
                    'store_request_id' => $storeRequest->id,
                    'store_request_item_id' => $item->id,
                    'event_type' => 'STOCK_RESERVED',
                    'field_name' => 'qty_reserved',
                    'old_value' => json_encode([
                        'qty_reserved' => $oldReserved,
                        'qty_available' => $oldAvailable,
                    ], JSON_THROW_ON_ERROR),
                    'new_value' => json_encode([
                        'qty_reserved' => $newReserved,
                        'qty_available' => $newAvailable,
                        'reserved_qty' => $requestQty,
                    ], JSON_THROW_ON_ERROR),
                    'reason' => 'Final Store Request approval.',
                    'metadata' => [
                        'warehouse_id' => $storeRequest->warehouse_id,
                        'item_id' => $item->item_id,
                        'approver_id' => $approverId,
                    ],
                    'user_id' => $approverId,
                ]);
            }

            $storeRequest->update([
                'status' => StoreRequest::STATUS_APPROVED,
                'approved_at' => now(),
                'updated_by' => $approverId,
            ]);

            return $storeRequest->fresh([
                'items',
                'warehouse',
                'requester',
            ]);
        });
    }

    /**
     * Release reserved stock when an approved Store Request is cancelled.
     *
     * Must run inside the Store Request cancellation transaction.
     */
    public function release(
        int $storeRequestId,
        int $actorId,
        string $reason
    ): StoreRequest {

        return DB::transaction(function () use (
            $storeRequestId,
            $actorId,
            $reason
        ): StoreRequest {

            $storeRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($storeRequestId);

            if ($storeRequest->status !== StoreRequest::STATUS_APPROVED) {
                throw new RuntimeException(
                    'Only an APPROVED Store Request can release its reservation.'
                );
            }

            $items = $storeRequest->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new RuntimeException(
                    'Store Request has no items to release.'
                );
            }

            foreach ($items as $item) {
                if ((float) $item->issued_qty > 0) {
                    throw new RuntimeException(
                        'Store Request cannot be cancelled because goods have already been issued.'
                    );
                }
            }

            $itemIds = $items
                ->pluck('item_id')
                ->unique()
                ->sort()
                ->values();

            $stocks = ItemStock::query()
                ->where('warehouse_id', $storeRequest->warehouse_id)
                ->whereIn('item_id', $itemIds)
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('item_id');

            /*
             * Validate all reservation balances before changing any stock.
             */
            foreach ($items as $item) {
                $stock = $stocks->get($item->item_id);

                if (! $stock) {
                    throw new RuntimeException(
                        "Stock balance not found for item [{$item->item_id}]."
                    );
                }

                $reservedQty = round((float) $stock->qty_reserved, 4);
                $requestQty = round((float) $item->request_qty, 4);

                if ($reservedQty + 0.0000001 < $requestQty) {
                    throw new RuntimeException(
                        "Reserved stock is insufficient to release item [{$item->item_id}]."
                    );
                }
            }

            /*
             * Release all reservations atomically.
             */
            foreach ($items as $item) {
                /** @var ItemStock $stock */
                $stock = $stocks->get($item->item_id);

                $oldReserved = round((float) $stock->qty_reserved, 4);
                $oldAvailable = round((float) $stock->qty_available, 4);

                $requestQty = round((float) $item->request_qty, 4);

                $newReserved = round($oldReserved - $requestQty, 4);
                $newAvailable = round(
                    (float) $stock->qty_on_hand - $newReserved,
                    4
                );

                if ($newReserved < 0 || $newAvailable < 0) {
                    throw new RuntimeException(
                        "Invalid stock balance while releasing item [{$item->item_id}]."
                    );
                }

                $stock->update([
                    'qty_reserved' => $newReserved,
                    'qty_available' => $newAvailable,
                ]);

                StoreRequestAudit::create([
                    'store_request_id' => $storeRequest->id,
                    'store_request_item_id' => $item->id,
                    'event_type' => 'STOCK_RESERVATION_RELEASED',
                    'field_name' => 'qty_reserved',
                    'old_value' => json_encode([
                        'qty_reserved' => $oldReserved,
                        'qty_available' => $oldAvailable,
                    ], JSON_THROW_ON_ERROR),
                    'new_value' => json_encode([
                        'qty_reserved' => $newReserved,
                        'qty_available' => $newAvailable,
                        'released_qty' => $requestQty,
                    ], JSON_THROW_ON_ERROR),
                    'reason' => $reason,
                    'metadata' => [
                        'warehouse_id' => $storeRequest->warehouse_id,
                        'item_id' => $item->item_id,
                        'actor_id' => $actorId,
                    ],
                    'user_id' => $actorId,
                ]);
            }

            return $storeRequest->fresh([
                'items',
                'warehouse',
                'requester',
            ]);
        });
    }

}