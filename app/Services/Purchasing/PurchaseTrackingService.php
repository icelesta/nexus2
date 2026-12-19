<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Models\AssignmentDirectMarket;
use App\Models\AssignmentDirectMarketItem;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseTrackingService
{
    /**
     * Get all active Purchase Tracking rows from PO and ADM.
     */
    public function getTrackingItems(): Collection
    {
        $poRows = $this->getPurchaseOrderItems();

        $admRows = $this->getAssignmentDirectMarketItems();

        return $poRows
            ->concat($admRows)
            ->sortBy(function (array $row): array {
                $priority = match ($row['tracking_status']) {
                    'OVERDUE' => 1,
                    'PARTIAL' => 2,
                    'ON_TRACK' => 3,
                    default => 4,
                };

                return [
                    $priority,
                    $row['expected_delivery_date'] ?? '9999-12-31',
                    $row['document_no'],
                ];
            })
            ->values();
    }

    /**
     * Purchase Order tracking rows.
     */
    protected function getPurchaseOrderItems(): Collection
    {
        $items = PurchaseOrderItem::query()
            ->with([
                'purchaseOrder.supplier',
            ])
            ->where('status', PurchaseOrderItem::STATUS_OPEN)
            ->whereHas('purchaseOrder', function ($query): void {
                $query
                    ->where(
                        'status',
                        PurchaseOrder::STATUS_ON_PROGRESS
                    )
                    ->where(
                        'approval_status',
                        PurchaseOrder::APPROVAL_APPROVED
                    );
            })
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        $itemIds = $items->pluck('id');

        $receivedMap = $this->getReceivedQuantities(
            'purchase_order_item_id',
            $itemIds
        );

        return $items
            ->map(function (PurchaseOrderItem $item) use ($receivedMap): ?array {
                $orderedQty = (float) $item->ordered_qty;

                $receivedQty = (float) (
                    $receivedMap[$item->id] ?? 0
                );

                $outstandingQty = round(
                    $orderedQty - $receivedQty,
                    4
                );

                if ($outstandingQty <= 0) {
                    return null;
                }

                $order = $item->purchaseOrder;

                $expectedDate = $item->delivery_date
                    ?? $order?->expected_delivery_date;

                return $this->formatTrackingRow([
                    'source_type' => 'PO',
                    'document_no' => $order?->document_no ?? '-',
                    'supplier' => $order?->supplier?->supplier_name ?? '-',
                    'item_code' => $item->item_code ?? '-',
                    'item_name' => $item->item_name ?? '-',
                    'uom' => $item->uom_code ?? '-',
                    'ordered_qty' => $orderedQty,
                    'received_qty' => $receivedQty,
                    'outstanding_qty' => $outstandingQty,
                    'expected_delivery_date' => $expectedDate,
                ]);
            })
            ->filter()
            ->values();
    }

    /**
     * Assignment Direct Market tracking rows.
     */
    protected function getAssignmentDirectMarketItems(): Collection
    {
        $items = AssignmentDirectMarketItem::query()
            ->with([
                'assignmentDirectMarket',
                'supplier',
            ])
            ->where(
                'status',
                AssignmentDirectMarketItem::STATUS_APPROVED
            )
            ->whereHas('assignmentDirectMarket', function ($query): void {
                $query->where(
                    'status',
                    AssignmentDirectMarket::STATUS_APPROVED
                );
            })
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        $itemIds = $items->pluck('id');

        $receivedMap = $this->getReceivedQuantities(
            'assignment_direct_market_item_id',
            $itemIds
        );

        return $items
            ->map(function (AssignmentDirectMarketItem $item) use ($receivedMap): ?array {
                $orderedQty = (float) $item->assigned_qty;

                $receivedQty = (float) (
                    $receivedMap[$item->id] ?? 0
                );

                $outstandingQty = round(
                    $orderedQty - $receivedQty,
                    4
                );

                if ($outstandingQty <= 0) {
                    return null;
                }

                $assignment = $item->assignmentDirectMarket;

                return $this->formatTrackingRow([
                    'source_type' => 'DM',
                    'document_no' => $assignment?->document_no ?? '-',
                    'supplier' => $item->supplier?->supplier_name ?? '-',
                    'item_code' => $item->item_code ?? '-',
                    'item_name' => $item->item_name ?? '-',
                    'uom' => $item->uom_code ?? '-',
                    'ordered_qty' => $orderedQty,
                    'received_qty' => $receivedQty,
                    'outstanding_qty' => $outstandingQty,
                    'expected_delivery_date' => $item->delivery_date,
                ]);
            })
            ->filter()
            ->values();
    }

    /**
     * Aggregate valid Receiving Record quantities.
     *
     * Only RECEIVED and CLOSE records are counted.
     * Soft-deleted receipt headers and items are excluded
     * by their Eloquent SoftDeletes scopes.
     */
    protected function getReceivedQuantities(
        string $foreignKey,
        Collection $itemIds
    ): Collection {
        if (! in_array($foreignKey, [
            'purchase_order_item_id',
            'assignment_direct_market_item_id',
        ], true)) {
            throw new \InvalidArgumentException(
                'Invalid receiving item reference.'
            );
        }

        return GoodsReceiptItem::query()
            ->select($foreignKey)
            ->selectRaw('SUM(received_qty) as total_received')
            ->whereIn($foreignKey, $itemIds)
            ->whereHas('goodsReceipt', function ($query): void {
                $query->whereIn('rr_status', [
                    'RECEIVED',
                    'CLOSE',
                ]);
            })
            ->groupBy($foreignKey)
            ->pluck('total_received', $foreignKey);
    }

    /**
     * Calculate status and normalize the row structure.
     */
    protected function formatTrackingRow(array $data): array
    {
        $expectedDate = $data['expected_delivery_date'];

        if ($expectedDate !== null) {
            $expectedDate = $expectedDate->format('Y-m-d');
        }

        $today = now()->toDateString();

        if (
            $expectedDate !== null
            && $expectedDate < $today
        ) {
            $status = 'OVERDUE';
        } elseif ($data['received_qty'] > 0) {
            $status = 'PARTIAL';
        } else {
            $status = 'ON_TRACK';
        }

        return [
            'source_type' => $data['source_type'],
            'document_no' => $data['document_no'],
            'supplier' => $data['supplier'],
            'item_code' => $data['item_code'],
            'item_name' => $data['item_name'],
            'uom' => $data['uom'],
            'ordered_qty' => $data['ordered_qty'],
            'received_qty' => $data['received_qty'],
            'outstanding_qty' => $data['outstanding_qty'],
            'expected_delivery_date' => $expectedDate,
            'tracking_status' => $status,
        ];
    }

    /**
     * Summary counts for the monitor dashboard.
     */
    public function getSummary(): array
    {
        $items = $this->getTrackingItems();

        return [
            'total' => $items->count(),
            'overdue' => $items->where('tracking_status', 'OVERDUE')->count(),
            'partial' => $items->where('tracking_status', 'PARTIAL')->count(),
            'on_track' => $items->where('tracking_status', 'ON_TRACK')->count(),
        ];
    }
}
