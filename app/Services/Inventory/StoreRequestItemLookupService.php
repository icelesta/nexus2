<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\InventoryStockMovement;
use App\Models\ItemStock;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Item;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StoreRequestItemLookupService
{

    /**
     * Get the latest Average Price movement at item selection time.
     *
     * The returned movement ID becomes the reference for the
     * Store Request item's permanent price snapshot.
     */
    public function getLatestAveragePriceMovement(
        int $itemId,
        int $warehouseId,
    ): ?InventoryStockMovement {
        return InventoryStockMovement::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('movement_type', 'RECEIPT')
            ->whereNotNull('avg_cost_after')
            ->latest('id')
            ->first([
                'id',
                'item_id',
                'warehouse_id',
                'avg_cost_after',
            ]);
    }

    /**
     * Get active inventory items that have a stock record
     * in the selected warehouse, including zero-stock items.
     */
    public function getItemsForWarehouse(
        int $warehouseId,
        ?string $search = null,
        int|string $perPage = 10,
        int $page = 1,
    ): LengthAwarePaginator {
        $search = trim((string) $search);

        $averagePriceQuery = InventoryStockMovement::query()
            ->select('avg_cost_after')
            ->whereColumn('item_id', 'item_stocks.item_id')
            ->whereColumn('warehouse_id', 'item_stocks.warehouse_id')
            ->where('movement_type', 'RECEIPT')
            ->whereNotNull('avg_cost_after')
            ->latest('id')
            ->limit(1);

        $lastBuyingPriceQuery = InventoryStockMovement::query()
            ->select('purchase_unit_cost')
            ->whereColumn('item_id', 'item_stocks.item_id')
            ->whereColumn('warehouse_id', 'item_stocks.warehouse_id')
            ->where('movement_type', 'RECEIPT')
            ->whereNotNull('purchase_unit_cost')
            ->latest('id')
            ->limit(1);

        $lastBuyingCurrencyQuery = InventoryStockMovement::query()
            ->select('purchase_currency_code')
            ->whereColumn('item_id', 'item_stocks.item_id')
            ->whereColumn('warehouse_id', 'item_stocks.warehouse_id')
            ->where('movement_type', 'RECEIPT')
            ->whereNotNull('purchase_unit_cost')
            ->latest('id')
            ->limit(1);

        $query = ItemStock::query()
            ->select('item_stocks.*')
            ->where('item_stocks.warehouse_id', $warehouseId)
            ->whereHas(
                'item',
                fn (Builder $query) => $query
                    ->inventory()
                    ->where('is_active', true)
            )
            ->with([
                'item.category',
                'item.baseUom',
                'warehouse',
            ])
            ->selectSub($averagePriceQuery, 'average_price_idr')
            ->selectSub($lastBuyingPriceQuery, 'last_buying_price')
            ->selectSub($lastBuyingCurrencyQuery, 'last_buying_currency')
            ->orderBy(
                Item::query()
                    ->select('item_code')
                    ->whereColumn('items.id', 'item_stocks.item_id')
                    ->limit(1)
            );

        if ($search !== '') {
            $query->whereHas(
                'item',
                fn (Builder $itemQuery) => $itemQuery
                    ->where(function (Builder $searchQuery) use ($search): void {
                        $searchQuery
                            ->where('item_code', 'like', "%{$search}%")
                            ->orWhere('item_name', 'like', "%{$search}%");
                    })
            );
        }

        $allowedPerPage = [10, 25, 50, 100];

        if ($perPage === 'ALL') {
            $perPage = max((clone $query)->count(), 1);
        } else {
            $perPage = in_array((int) $perPage, $allowedPerPage, true)
                ? (int) $perPage
                : 10;
        }

        $total = (clone $query)->count();

        $lastPage = max(
            1,
            (int) ceil($total / $perPage)
        );

        $page = min(max($page, 1), $lastPage);

        return $query->paginate(
            $perPage,
            ['*'],
            'page',
            $page,
        );
    }
}