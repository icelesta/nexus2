<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\Item;
use App\Models\ItemStock;
use App\Models\StoreRequest;
use App\Models\StoreRequestItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreRequestItemService
{
    public function __construct(
        protected StoreRequestAuditService $auditService,
    ) {}

    /**
     * Build item defaults from Item Master.
     *
     * @return array<string, mixed>
     */
    public function buildDefaults(
        Item $item,
        StoreRequest $storeRequest,
    ): array {
        $this->validateActiveInventoryItem($item);

        return [
            'item_id' => $item->id,
            'item_code' => $item->item_code,
            'item_name' => $item->item_name,
            'uom_id' => $item->base_uom_id,
            'available_stock' => $this->getAvailableStock(
                (int) $item->id,
                (int) $storeRequest->warehouse_id,
            ),
            'request_qty' => 0,
            'remarks' => null,
        ];
    }

    /**
     * Get active inventory items for the selected warehouse.
     *
     * Items with zero stock remain visible.
     *
     * @return Collection<int, Item>
     */
    public function getAvailableItems(
        StoreRequest $storeRequest,
    ): Collection {
        $this->validateWarehouse($storeRequest);

        return Item::query()
            ->inventory()
            ->where('is_active', true)
            ->with('baseUom')
            ->orderBy('item_code')
            ->get();
    }

    /**
     * Get available stock for one item and warehouse.
     */
    public function getAvailableStock(
        int $itemId,
        int $warehouseId,
    ): float {
        $stock = ItemStock::query()
            ->item($itemId)
            ->warehouse($warehouseId)
            ->first();

        return (float) ($stock?->qty_available ?? 0);
    }

    /**
     * Create an SR item.
     *
     * Only DRAFT SR can receive new items.
     *
     * @param array<string, mixed> $data
     */
    public function create(
        StoreRequest $storeRequest,
        array $data,
    ): StoreRequestItem {
        return DB::transaction(function () use (
            $storeRequest,
            $data,
        ): StoreRequestItem {
            $lockedRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($storeRequest->id);

            $this->validateDraft($lockedRequest);

            $payload = $this->prepare(
                $lockedRequest,
                $data,
            );

            $item = $lockedRequest->items()->create([
                'item_id' => $payload['item_id'],
                'uom_id' => $payload['uom_id'],
                'request_qty' => $payload['request_qty'],
                'available_qty_snapshot' => $payload['available_qty'],
                'issued_qty' => 0,
                'remarks' => $payload['remarks'],
                'created_by' => auth()->id(),
            ]);

            $this->auditService->record(
                storeRequest: $lockedRequest,
                eventType: 'ITEM_CREATED',
                item: $item,
                newValue: $this->itemSnapshot($item),
            );

            return $item->refresh();
        });
    }

    /**
     * Update an existing SR item.
     *
     * @param array<string, mixed> $data
     */
    public function update(
        StoreRequestItem $item,
        array $data,
    ): StoreRequestItem {
        return DB::transaction(function () use (
            $item,
            $data,
        ): StoreRequestItem {
            $lockedItem = StoreRequestItem::query()
                ->lockForUpdate()
                ->findOrFail($item->id);

            $lockedRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($lockedItem->store_request_id);

            $this->validateDraft($lockedRequest);

            $oldValue = $this->itemSnapshot($lockedItem);

            $payload = $this->prepare(
                $lockedRequest,
                $data,
                (int) $lockedItem->id,
            );

            $lockedItem->update([
                'item_id' => $payload['item_id'],
                'uom_id' => $payload['uom_id'],
                'request_qty' => $payload['request_qty'],
                'available_qty_snapshot' => $payload['available_qty'],
                'remarks' => $payload['remarks'],
                'updated_by' => auth()->id(),
            ]);

            $lockedItem->refresh();

            $this->auditService->record(
                storeRequest: $lockedRequest,
                eventType: 'ITEM_UPDATED',
                item: $lockedItem,
                oldValue: $oldValue,
                newValue: $this->itemSnapshot($lockedItem),
            );

            return $lockedItem;
        });
    }

    /**
     * Reduce Request Qty by the authorized Department Head
     * before Level 1 approval is completed.
     *
     * Only request_qty and updated_by may be changed.
     */
    public function reduceRequestQtyByDepartmentHead(
        StoreRequestItem $item,
        string|int|float $newQty,
    ): StoreRequestItem {
        return DB::transaction(function () use (
            $item,
            $newQty,
        ): StoreRequestItem {
            // Validate quantity input.
            Validator::make(
                ['request_qty' => $newQty],
                [
                    'request_qty' => [
                        'required',
                        'numeric',
                        'gt:0',
                        'decimal:0,4',
                    ],
                ],
            )->validate();

            $user = auth()->user();

            if (! $user instanceof \App\Models\User) {
                throw new RuntimeException(
                    'Authenticated user is required.'
                );
            }

            // Lock SR first to synchronize with approval processing.
            $lockedRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($item->store_request_id);

            if (
                $lockedRequest->status !== StoreRequest::STATUS_WAITING_APPROVAL
            ) {
                throw new RuntimeException(
                    'Request Qty can only be reduced before Level 1 approval.'
                );
            }

            // Verify the acting user is an active Dept Head
            // in the same company and department as this SR.
            $isDepartmentHead = $user->roles()
                ->where('roles.name', 'Dept Head')
                ->where('roles.guard_name', 'web')
                ->where('roles.is_active', true)
                ->exists();

            if (
                ! $user->is_active
                || ! $isDepartmentHead
                || (int) $user->company_id !== (int) $lockedRequest->company_id
                || (int) $user->department_id !== (int) $lockedRequest->department_id
            ) {
                throw new RuntimeException(
                    'Only the authorized Department Head of this department may reduce Request Qty.'
                );
            }

            // Lock the current Store Request approval transaction.
            $transaction = \App\Models\ApprovalTransaction::query()
                ->where('document_type', 'STORE_REQUEST')
                ->where('document_id', $lockedRequest->getKey())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (
                ! $transaction
                || $transaction->status !== 'PENDING'
                || (int) $transaction->current_level !== 1
            ) {
                throw new RuntimeException(
                    'Level 1 approval is no longer available for quantity adjustment.'
                );
            }

            // Lock and verify Level 1 approval step.
            $step = $transaction->steps()
                ->where('approval_level', 1)
                ->lockForUpdate()
                ->first();

            if (! $step || $step->status !== 'PENDING') {
                throw new RuntimeException(
                    'Level 1 approval has already been processed.'
                );
            }

            // Reuse the existing approval authorization rules,
            // including explicit assigned-approver validation.
            $approvalService = app(
                \App\Services\Approval\ApprovalTransactionService::class
            );

            if (! $approvalService->canApprove($transaction, $user)) {
                throw new RuntimeException(
                    'You are not authorized to adjust this Store Request.'
                );
            }

            // Lock the SR item after the SR and approval records.
            $lockedItem = StoreRequestItem::query()
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            if (
                (int) $lockedItem->store_request_id
                !== (int) $lockedRequest->getKey()
            ) {
                throw new RuntimeException(
                    'Store Request item does not belong to this document.'
                );
            }

            $oldQty = (float) $lockedItem->request_qty;
            $newQtyValue = (float) $newQty;

            if ($newQtyValue >= $oldQty) {
                throw ValidationException::withMessages([
                    'request_qty' => 'New Request Qty must be lower than the original quantity.',
                ]);
            }

            $oldValue = [
                'request_qty' => $lockedItem->request_qty,
            ];

            // Only these two database fields are updated.
            $lockedItem->update([
                'request_qty' => $newQtyValue,
                'updated_by' => $user->getKey(),
            ]);

            $lockedItem->refresh();

            $this->auditService->record(
                storeRequest: $lockedRequest,
                eventType: 'REQUEST_QTY_REDUCED',
                item: $lockedItem,
                oldValue: $oldValue,
                newValue: [
                    'request_qty' => $lockedItem->request_qty,
                ],
                fieldName: 'request_qty',
                metadata: [
                    'adjusted_by_role' => 'Dept Head',
                    'approval_level' => 1,
                ],
            );

            return $lockedItem;
        });
    }

    /**
     * Soft delete an SR item.
     */
    public function delete(
        StoreRequestItem $item,
    ): void {
        DB::transaction(function () use ($item): void {
            $lockedItem = StoreRequestItem::query()
                ->lockForUpdate()
                ->findOrFail($item->id);

            $lockedRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($lockedItem->store_request_id);

            $this->validateDraft($lockedRequest);

            $oldValue = $this->itemSnapshot($lockedItem);

            $lockedItem->update([
                'deleted_by' => auth()->id(),
            ]);

            $lockedItem->delete();

            $this->auditService->record(
                storeRequest: $lockedRequest,
                eventType: 'ITEM_DELETED',
                item: $lockedItem,
                oldValue: $oldValue,
            );
        });
    }

    /**
     * Remove all items from a DRAFT SR.
     */
    public function clearItems(
        StoreRequest $storeRequest,
    ): void {
        DB::transaction(function () use ($storeRequest): void {
            $lockedRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($storeRequest->id);

            $this->validateDraft($lockedRequest);

            $items = $lockedRequest->items()
                ->lockForUpdate()
                ->get();

            foreach ($items as $item) {
                $oldValue = $this->itemSnapshot($item);

                $item->update([
                    'deleted_by' => auth()->id(),
                ]);

                $item->delete();

                $this->auditService->record(
                    storeRequest: $lockedRequest,
                    eventType: 'ITEM_DELETED',
                    item: $item,
                    oldValue: $oldValue,
                );
            }
        });
    }

    /**
     * Prepare and validate item payload.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function prepare(
        StoreRequest $storeRequest,
        array $data,
        ?int $ignoreItemId = null,
    ): array {
        Validator::make($data, [
            'item_id' => [
                'required',
                'integer',
                'exists:items,id',
            ],
            'request_qty' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
            ],
            'remarks' => [
                'nullable',
                'string',
            ],
        ])->validate();

        $item = Item::query()
            ->findOrFail((int) $data['item_id']);

        $this->validateActiveInventoryItem($item);

        $duplicate = $storeRequest->items()
            ->where('item_id', $item->id)
            ->when(
                $ignoreItemId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $ignoreItemId,
                ),
            )
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'item_id' => 'Item tersebut sudah ada dalam Store Request ini.',
            ]);
        }

        $this->validateWarehouse($storeRequest);

        $availableStock = $this->getAvailableStock(
            (int) $item->id,
            (int) $storeRequest->warehouse_id,
        );

        $requestQty = (float) $data['request_qty'];

        if ($requestQty > $availableStock) {
            throw ValidationException::withMessages([
                'request_qty' => sprintf(
                    'Request Qty %.4f melebihi Available Stock %.4f.',
                    $requestQty,
                    $availableStock,
                ),
            ]);
        }

        if (empty($item->base_uom_id)) {
            throw new RuntimeException(
                "Item {$item->item_code} belum memiliki Base UOM."
            );
        }

        return [
            'item_id' => (int) $item->id,
            'uom_id' => (int) $item->base_uom_id,
            'request_qty' => $requestQty,
            'available_qty' => $availableStock,
            'remarks' => $data['remarks'] ?? null,
        ];
    }

    /**
     * Validate active inventory item.
     */
    protected function validateActiveInventoryItem(
        Item $item,
    ): void {
        if (! $item->is_active || ! $item->is_inventory) {
            throw ValidationException::withMessages([
                'item_id' => 'Item harus aktif dan merupakan Inventory Item.',
            ]);
        }
    }

    /**
     * Validate selected warehouse.
     */
    protected function validateWarehouse(
        StoreRequest $storeRequest,
    ): void {
        $warehouse = $storeRequest->warehouse;

        if (
            ! $warehouse
            || ! $warehouse->is_active
            || (int) $warehouse->company_id !== (int) $storeRequest->company_id
        ) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Warehouse tidak aktif atau bukan milik Company Store Request.',
            ]);
        }
    }

    /**
     * Validate DRAFT status and document ownership.
     */
    protected function validateDraft(
        StoreRequest $storeRequest,
    ): void {
        if (! $storeRequest->canEdit()) {
            throw new RuntimeException(
                'Store Request hanya dapat diubah ketika berstatus DRAFT.'
            );
        }

        $userId = auth()->id();

        if (
            $userId === null
            || (int) $storeRequest->created_by !== (int) $userId
        ) {
            throw new RuntimeException(
                'Hanya pembuat Store Request yang dapat mengubah item dokumen ini.'
            );
        }
    }

    /**
     * Build audit snapshot.
     *
     * @return array<string, mixed>
     */
    protected function itemSnapshot(
        StoreRequestItem $item,
    ): array {
        return [
            'item_id' => $item->item_id,
            'uom_id' => $item->uom_id,
            'request_qty' => $item->request_qty,
            'available_qty_snapshot' => $item->available_qty_snapshot,
            'issued_qty' => $item->issued_qty,
            'remarks' => $item->remarks,
        ];
    }
}