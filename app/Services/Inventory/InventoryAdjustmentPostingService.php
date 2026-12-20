<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentItem;
use App\Models\InventoryStockMovement;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryAdjustmentPostingService
{
    public function __construct(
        protected InventoryAdjustmentAccessService $accessService,
        protected InventoryAdjustmentAuditService $auditService,
    ) {}

    /**
     * Post an approved Inventory Adjustment.
     *
     * Can run inside an existing approval transaction.
     * Any posting failure must roll back the entire operation.
     */
    public function postApproved(
        int $adjustmentId,
        int $actorId
    ): InventoryAdjustment {
        return DB::transaction(function () use (
            $adjustmentId,
            $actorId
        ) {
            $actor = User::query()->findOrFail($actorId);

            $adjustment = InventoryAdjustment::query()
                ->whereKey($adjustmentId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $adjustment->isApproved()) {
                throw new RuntimeException(
                    'Only an approved Inventory Adjustment can be posted.'
                );
            }

            if (! $this->accessService->canOperateAdjustment(
                $adjustment,
                $actor
            )) {
                throw new RuntimeException(
                    'Inventory Adjustment location is not active or accessible.'
                );
            }

            $items = InventoryAdjustmentItem::query()
                ->where(
                    'inventory_adjustment_id',
                    $adjustment->getKey()
                )
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new RuntimeException(
                    'Inventory Adjustment has no items to post.'
                );
            }

            foreach ($items as $item) {
                $this->postItem(
                    $adjustment,
                    $item,
                    $actorId
                );
            }

            $adjustment->forceFill([
                'status' => InventoryAdjustment::STATUS_POSTED,
                'posted_by' => $actorId,
                'posted_at' => now(),
                'updated_by' => $actorId,
            ])->save();

            $this->auditService->record(
                adjustment: $adjustment,
                eventType: 'POSTED',
                newValue: [
                    'status' => InventoryAdjustment::STATUS_POSTED,
                    'posted_by' => $actorId,
                    'posted_at' => $adjustment->posted_at?->toISOString(),
                ],
                actorId: $actorId,
            );

            return $adjustment->fresh([
                'items',
                'warehouse',
                'department',
            ]);
        });
    }

    protected function postItem(
        InventoryAdjustment $adjustment,
        InventoryAdjustmentItem $item,
        int $actorId
    ): void {
        $itemId = (int) $item->item_id;
        $warehouseId = (int) $adjustment->warehouse_id;
        $quantity = round((float) $item->quantity, 4);

        if (
            $itemId <= 0
            || $warehouseId <= 0
            || $quantity <= 0
        ) {
            throw new RuntimeException(
                'Invalid Inventory Adjustment item data.'
            );
        }

        /*
         * Double posting protection.
         * The database unique constraint on inventory_adjustment_item_id
         * provides an additional protection layer.
         */
        $alreadyPosted = InventoryStockMovement::query()
            ->where(
                'inventory_adjustment_item_id',
                $item->getKey()
            )
            ->lockForUpdate()
            ->exists();

        if ($alreadyPosted) {
            throw new RuntimeException(
                "Adjustment item [{$item->getKey()}] has already been posted."
            );
        }

        /*
         * Revalidate inventory item and Base UOM.
         */
        $masterItem = Item::query()
            ->active()
            ->inventory()
            ->with('baseUom')
            ->find($itemId);

        if (
            ! $masterItem
            || ! $masterItem->baseUom
            || ! $masterItem->baseUom->is_active
            || (int) $masterItem->base_uom_id !== (int) $item->uom_id
        ) {
            throw new RuntimeException(
                "Item [{$itemId}] or its Base UOM is no longer valid."
            );
        }

        /*
         * Ensure stock balance row exists.
         */
        DB::table('item_stocks')->insertOrIgnore([
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'qty_on_hand' => 0,
            'qty_reserved' => 0,
            'qty_available' => 0,
        ]);

        /*
         * Lock stock balance before calculating anything.
         */
        $stock = ItemStock::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            throw new RuntimeException(
                "Unable to lock stock for item [{$itemId}]."
            );
        }

        $qtyBefore = round((float) $stock->qty_on_hand, 4);
        $reservedBefore = round((float) $stock->qty_reserved, 4);
        $availableBefore = round((float) $stock->qty_available, 4);

        /*
         * Validate stock invariant.
         */
        if (
            round($qtyBefore - $reservedBefore, 4)
            !== $availableBefore
        ) {
            throw new RuntimeException(
                "Stock balance invariant failed for item [{$itemId}]."
            );
        }

        /*
         * Get the latest available MWA snapshot.
         *
         * RECEIPT and ADJUSTMENT movements carry valuation snapshots.
         * ISSUE movements do not change MWA.
         */
        $latestValuation = InventoryStockMovement::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->whereNotNull('avg_cost_after')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if ($qtyBefore > 0 && ! $latestValuation) {
            throw new RuntimeException(
                "No Average Cost history exists for item [{$itemId}]."
            );
        }

        $averageCostBefore = $qtyBefore > 0
            ? round((float) $latestValuation->avg_cost_after, 4)
            : 0.0000;

        if (
            $item->adjustment_type
            === InventoryAdjustmentItem::TYPE_INCREASE
        ) {
            $this->postIncrease(
                $adjustment,
                $item,
                $stock,
                $qtyBefore,
                $reservedBefore,
                $availableBefore,
                $averageCostBefore,
                $latestValuation,
                $actorId
            );

            return;
        }

        if (
            $item->adjustment_type
            === InventoryAdjustmentItem::TYPE_DECREASE
        ) {
            $this->postDecrease(
                $adjustment,
                $item,
                $stock,
                $qtyBefore,
                $reservedBefore,
                $availableBefore,
                $averageCostBefore,
                $actorId
            );

            return;
        }

        throw new RuntimeException(
            "Unsupported adjustment type for item [{$itemId}]."
        );
    }

    protected function postIncrease(
        InventoryAdjustment $adjustment,
        InventoryAdjustmentItem $item,
        ItemStock $stock,
        float $qtyBefore,
        float $reservedBefore,
        float $availableBefore,
        float $averageCostBefore,
        ?InventoryStockMovement $latestValuation,
        int $actorId
    ): void {
        $quantity = round((float) $item->quantity, 4);

        if (
            $item->valuation_method
            === InventoryAdjustmentItem::VALUATION_MANUAL_COST
        ) {
            $unitCost = round((float) $item->unit_cost, 4);
        } elseif (
            $item->valuation_method
            === InventoryAdjustmentItem::VALUATION_LATEST_AVERAGE_COST
        ) {
            if (! $latestValuation) {
                throw new RuntimeException(
                    'Latest Average Cost is unavailable. '
                    . 'Select Manual Cost for this item.'
                );
            }

            $unitCost = round(
                (float) $latestValuation->avg_cost_after,
                4
            );
        } else {
            throw new RuntimeException(
                'Invalid valuation method for Adjustment Increase.'
            );
        }

        if (! is_finite($unitCost) || $unitCost < 0) {
            throw new RuntimeException(
                'Adjustment unit cost cannot be negative or invalid.'
            );
        }

        $qtyAfter = round($qtyBefore + $quantity, 4);

        if ($qtyAfter <= 0) {
            throw new RuntimeException(
                'Invalid stock balance after Adjustment Increase.'
            );
        }

        /*
         * Moving Weighted Average calculation.
         */
        $averageCostAfter = round(
            (
                ($qtyBefore * $averageCostBefore)
                + ($quantity * $unitCost)
            ) / $qtyAfter,
            4
        );

        $availableAfter = round(
            $availableBefore + $quantity,
            4
        );

        $totalCost = round(
            $quantity * $unitCost,
            4
        );

        /*
         * Increase physical and available stock.
         * Reservation remains unchanged.
         */
        $stock->forceFill([
            'qty_on_hand' => $qtyAfter,
            'qty_available' => $availableAfter,
        ])->save();

        $item->forceFill([
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'qty_before' => $qtyBefore,
            'qty_after' => $qtyAfter,
            'avg_cost_before' => $averageCostBefore,
            'avg_cost_after' => $averageCostAfter,
            'updated_by' => $actorId,
        ])->save();

        $this->createMovement(
            $adjustment,
            $item,
            'ADJUSTMENT_IN',
            $quantity,
            $qtyBefore,
            $qtyAfter,
            $unitCost,
            $averageCostBefore,
            $averageCostAfter,
            $actorId
        );

        $this->auditItemPosting(
            $adjustment,
            $item,
            $qtyBefore,
            $qtyAfter,
            $reservedBefore,
            $availableBefore,
            $availableAfter,
            $averageCostBefore,
            $averageCostAfter,
            $actorId
        );
    }

    protected function postDecrease(
        InventoryAdjustment $adjustment,
        InventoryAdjustmentItem $item,
        ItemStock $stock,
        float $qtyBefore,
        float $reservedBefore,
        float $availableBefore,
        float $averageCostBefore,
        int $actorId
    ): void {
        $quantity = round((float) $item->quantity, 4);

        if (
            $item->valuation_method
            !== InventoryAdjustmentItem::VALUATION_AVERAGE_COST
        ) {
            throw new RuntimeException(
                'Adjustment Decrease must use Average Cost.'
            );
        }

        if (
            $quantity > $availableBefore
            || $quantity > $qtyBefore
        ) {
            throw new RuntimeException(
                "Insufficient available stock for item [{$item->item_id}]."
            );
        }

        $qtyAfter = round(
            $qtyBefore - $quantity,
            4
        );

        $availableAfter = round(
            $availableBefore - $quantity,
            4
        );

        /*
         * Decrease uses current MWA.
         * MWA itself remains unchanged.
         */
        $averageCostAfter = $averageCostBefore;
        $unitCost = $averageCostBefore;

        $totalCost = round(
            $quantity * $unitCost,
            4
        );

        $stock->forceFill([
            'qty_on_hand' => $qtyAfter,
            'qty_available' => $availableAfter,
        ])->save();

        $item->forceFill([
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'qty_before' => $qtyBefore,
            'qty_after' => $qtyAfter,
            'avg_cost_before' => $averageCostBefore,
            'avg_cost_after' => $averageCostAfter,
            'updated_by' => $actorId,
        ])->save();

        $this->createMovement(
            $adjustment,
            $item,
            'ADJUSTMENT_OUT',
            $quantity,
            $qtyBefore,
            $qtyAfter,
            $unitCost,
            $averageCostBefore,
            $averageCostAfter,
            $actorId
        );

        $this->auditItemPosting(
            $adjustment,
            $item,
            $qtyBefore,
            $qtyAfter,
            $reservedBefore,
            $availableBefore,
            $availableAfter,
            $averageCostBefore,
            $averageCostAfter,
            $actorId
        );
    }

    protected function createMovement(
        InventoryAdjustment $adjustment,
        InventoryAdjustmentItem $item,
        string $movementType,
        float $quantity,
        float $balanceBefore,
        float $balanceAfter,
        float $unitCost,
        float $averageCostBefore,
        float $averageCostAfter,
        int $actorId
    ): void {
        InventoryStockMovement::query()->create([
            'item_id' => $item->item_id,
            'warehouse_id' => $adjustment->warehouse_id,

            'inventory_adjustment_id' => $adjustment->getKey(),
            'inventory_adjustment_item_id' => $item->getKey(),

            'movement_type' => $movementType,
            'quantity' => $quantity,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,

            'unit_cost_idr' => $unitCost,
            'avg_cost_before' => $averageCostBefore,
            'avg_cost_after' => $averageCostAfter,

            'reference_type' => 'INVENTORY_ADJUSTMENT',
            'reference_id' => $adjustment->getKey(),

            'remarks' => $item->remarks
                ?? $adjustment->remarks,

            'created_by' => $actorId,
            'created_at' => now(),
        ]);
    }

    protected function auditItemPosting(
        InventoryAdjustment $adjustment,
        InventoryAdjustmentItem $item,
        float $qtyBefore,
        float $qtyAfter,
        float $reservedQty,
        float $availableBefore,
        float $availableAfter,
        float $averageCostBefore,
        float $averageCostAfter,
        int $actorId
    ): void {
        $this->auditService->record(
            adjustment: $adjustment,
            eventType: 'POSTED',
            item: $item,
            oldValue: [
                'qty_on_hand' => $qtyBefore,
                'qty_reserved' => $reservedQty,
                'qty_available' => $availableBefore,
                'average_cost' => $averageCostBefore,
            ],
            newValue: [
                'qty_on_hand' => $qtyAfter,
                'qty_reserved' => $reservedQty,
                'qty_available' => $availableAfter,
                'average_cost' => $averageCostAfter,
            ],
            actorId: $actorId,
        );
    }
}