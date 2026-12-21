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
     * Release remaining reserved stock when an approved or partially
     * issued Store Request is cancelled.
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

            if (! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)) {
                throw new RuntimeException(
                    'Only an APPROVED or PARTIALLY ISSUED Store Request can release its reservation.'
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

            $releaseByItem = [];
            $releaseLines = [];

            foreach ($items as $item) {
                $requestQty = round((float) $item->request_qty, 4);
                $issuedQty = round((float) $item->issued_qty, 4);

                if (
                    $requestQty <= 0
                    || $issuedQty < 0
                    || $issuedQty > $requestQty + 0.0000001
                ) {
                    throw new RuntimeException(
                        "Invalid request or issued quantity for item [{$item->item_id}]."
                    );
                }

                $remainingQty = round($requestQty - $issuedQty, 4);

                if ($remainingQty <= 0) {
                    continue;
                }

                $itemId = (int) $item->item_id;

                $releaseByItem[$itemId] = round(
                    ($releaseByItem[$itemId] ?? 0) + $remainingQty,
                    4
                );

                $releaseLines[] = [
                    'item' => $item,
                    'request_qty' => $requestQty,
                    'issued_qty' => $issuedQty,
                    'remaining_qty' => $remainingQty,
                ];
            }

            if ($releaseByItem === []) {
                throw new RuntimeException(
                    'No outstanding stock reservation found for this Store Request.'
                );
            }

            $itemIds = collect(array_keys($releaseByItem))
                ->sort()
                ->values();

            $stocks = ItemStock::query()
                ->where('warehouse_id', $storeRequest->warehouse_id)
                ->whereIn('item_id', $itemIds)
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('item_id');

            $auditBalances = [];

            foreach ($releaseByItem as $itemId => $totalReleaseQty) {
                $stock = $stocks->get($itemId);

                if (! $stock) {
                    throw new RuntimeException(
                        "Stock balance not found for item [{$itemId}]."
                    );
                }

                $onHand = round((float) $stock->qty_on_hand, 4);
                $reserved = round((float) $stock->qty_reserved, 4);
                $available = round((float) $stock->qty_available, 4);

                if (
                    $reserved + 0.0000001 < $totalReleaseQty
                    || $reserved < 0
                    || $onHand < 0
                    || $reserved > $onHand + 0.0000001
                    || abs(($onHand - $reserved) - $available) > 0.0000001
                ) {
                    throw new RuntimeException(
                        "Invalid or insufficient reservation balance for item [{$itemId}]."
                    );
                }

                $newReserved = round($reserved - $totalReleaseQty, 4);
                $newAvailable = round($onHand - $newReserved, 4);

                $auditBalances[$itemId] = [
                    'reserved' => $reserved,
                    'available' => $available,
                    'on_hand' => $onHand,
                    'new_reserved' => $newReserved,
                    'new_available' => $newAvailable,
                ];
            }

            /*
             * Update each stock row once.
             * Physical stock is never changed by cancellation.
             */
            foreach ($releaseByItem as $itemId => $totalReleaseQty) {
                $stock = $stocks->get($itemId);
                $balance = $auditBalances[$itemId];

                $stock->update([
                    'qty_reserved' => $balance['new_reserved'],
                    'qty_available' => $balance['new_available'],
                ]);
            }

            /*
             * Record each SR item's remaining reservation release.
             */
            foreach ($releaseLines as $line) {
                $item = $line['item'];
                $itemId = (int) $item->item_id;
                $remainingQty = $line['remaining_qty'];

                $balance = $auditBalances[$itemId];

                $oldReserved = $balance['reserved'];
                $oldAvailable = $balance['available'];

                $newReserved = round(
                    $oldReserved - $remainingQty,
                    4
                );

                $newAvailable = round(
                    $balance['on_hand'] - $newReserved,
                    4
                );

                StoreRequestAudit::create([
                    'store_request_id' => $storeRequest->id,
                    'store_request_item_id' => $item->id,
                    'event_type' => 'STOCK_RESERVATION_RELEASED',
                    'field_name' => 'qty_reserved',
                    'old_value' => json_encode([
                        'qty_reserved' => $oldReserved,
                        'qty_available' => $oldAvailable,
                        'request_qty' => $line['request_qty'],
                        'issued_qty' => $line['issued_qty'],
                    ], JSON_THROW_ON_ERROR),
                    'new_value' => json_encode([
                        'qty_reserved' => $newReserved,
                        'qty_available' => $newAvailable,
                        'released_qty' => $remainingQty,
                        'issued_qty_preserved' => $line['issued_qty'],
                    ], JSON_THROW_ON_ERROR),
                    'reason' => $reason,
                    'metadata' => [
                        'warehouse_id' => $storeRequest->warehouse_id,
                        'item_id' => $itemId,
                        'actor_id' => $actorId,
                        'request_qty' => $line['request_qty'],
                        'issued_qty' => $line['issued_qty'],
                        'remaining_qty_released' => $remainingQty,
                    ],
                    'user_id' => $actorId,
                ]);

                $auditBalances[$itemId]['reserved'] = $newReserved;
                $auditBalances[$itemId]['available'] = $newAvailable;
            }

            return $storeRequest->fresh([
                'items',
                'warehouse',
                'requester',
            ]);
        });
    }

}