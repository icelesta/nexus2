<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\ChartOfAccount;
use App\Models\InventoryStockMovement;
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
            'allocation_journal_coa_id' => $storeRequest->allocation_journal_coa_id,
            'allocation_journal_is_default' => true,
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
     * Resolve the selected Average Price movement.
     *
     * The movement ID is captured when the user selects an item.
     * Never replace it with the latest movement during Save.
     */
    protected function resolveSelectedAveragePrice(
        int $itemId,
        int $warehouseId,
        mixed $movementId,
    ): ?string {
        if (
            ! is_numeric($movementId)
            || (int) $movementId <= 0
        ) {
            return null;
        }

        $movement = InventoryStockMovement::query()
            ->whereKey((int) $movementId)
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('movement_type', 'RECEIPT')
            ->whereNotNull('avg_cost_after')
            ->first();

        return $movement !== null
            ? (string) $movement->avg_cost_after
            : null;
    }

    /**
     * Calculate Total Amount using BCMath.
     *
     * Quantity and price use 4 decimal places.
     * The final amount is rounded to 4 decimal places.
     */
    public function calculateTotalAmount(
        string|int|float $requestQty,
        string|int|float $averagePrice,
    ): string {
        $amount = bcmul(
            (string) $requestQty,
            (string) $averagePrice,
            8,
        );

        return bcadd(
            $amount,
            '0.00005',
            4,
        );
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

            $averagePrice = $this->resolveSelectedAveragePrice(
                (int) $payload['item_id'],
                (int) $lockedRequest->warehouse_id,
                $data['average_price_movement_id'] ?? null,
            );

            if ($averagePrice === null) {
                throw ValidationException::withMessages([
                    'item_id' => 'Average Price belum tersedia untuk item pada Warehouse yang dipilih. Item tidak dapat disimpan.',
                ]);
            }

            $totalAmount = $this->calculateTotalAmount(
                $payload['request_qty'],
                $averagePrice,
            );

            $item = $lockedRequest->items()->create([
                'item_id' => $payload['item_id'],
                'uom_id' => $payload['uom_id'],
                'request_qty' => $payload['request_qty'],
                'average_price_snapshot' => $averagePrice,
                'total_amount' => $totalAmount,
                'available_qty_snapshot' => $payload['available_qty'],
                'qty_on_hand_snapshot' => $payload['qty_on_hand_snapshot'],
                'issued_qty' => 0,
                'allocation_journal_coa_id' => $payload['allocation_journal_coa_id'],
                'allocation_journal_is_default' => $payload['allocation_journal_is_default'],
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

            $isReselected = filter_var(
                $data['average_price_reselected'] ?? false,
                FILTER_VALIDATE_BOOLEAN,
            );

            $itemIdChanged = (int) $payload['item_id']
                !== (int) $lockedItem->item_id;

            if ($itemIdChanged && ! $isReselected) {
                throw ValidationException::withMessages([
                    'item_id' => 'Item harus dipilih ulang melalui pemilihan Inventory Item.',
                ]);
            }

            if ($isReselected) {
                $averagePrice = $this->resolveSelectedAveragePrice(
                    (int) $payload['item_id'],
                    (int) $lockedRequest->warehouse_id,
                    $data['average_price_movement_id'] ?? null,
                );
            } else {
                $averagePrice = $lockedItem->average_price_snapshot !== null
                    ? (string) $lockedItem->average_price_snapshot
                    : null;
            }

            if ($averagePrice === null) {
                throw ValidationException::withMessages([
                    'item_id' => 'Snapshot Average Price belum tersedia. Silakan pilih ulang item untuk mengambil harga terbaru.',
                ]);
            }

            $totalAmount = $this->calculateTotalAmount(
                $payload['request_qty'],
                $averagePrice,
            );

            $lockedItem->update([
                'item_id' => $payload['item_id'],
                'uom_id' => $payload['uom_id'],
                'request_qty' => $payload['request_qty'],
                'average_price_snapshot' => $averagePrice,
                'total_amount' => $totalAmount,
                'available_qty_snapshot' => $payload['available_qty'],
                'allocation_journal_coa_id' => $payload['allocation_journal_coa_id'],
                'allocation_journal_is_default' => $payload['allocation_journal_is_default'],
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
     * Only request_qty, total_amount, and updated_by may be changed.
     * The average_price_snapshot must remain unchanged.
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


            $oldQty = (string) $lockedItem->request_qty;
            $newQtyValue = (string) $newQty;

            if (bccomp($newQtyValue, $oldQty, 4) >= 0) {
                throw ValidationException::withMessages([
                    'request_qty' => 'New Request Qty must be lower than the original quantity.',
                ]);
            }

            $averagePrice = $lockedItem->average_price_snapshot;

            if ($averagePrice === null) {
                throw ValidationException::withMessages([
                    'request_qty' => 'Snapshot Average Price belum tersedia. Total Amount tidak dapat dihitung.',
                ]);
            }

            $oldValue = [
                'request_qty' => $lockedItem->request_qty,
                'average_price_snapshot' => $lockedItem->average_price_snapshot,
                'total_amount' => $lockedItem->total_amount,
            ];

            $totalAmount = $this->calculateTotalAmount(
                $newQtyValue,
                (string) $averagePrice,
            );

            // Preserve the price snapshot and recalculate the amount.
            $lockedItem->update([
                'request_qty' => $newQtyValue,
                'total_amount' => $totalAmount,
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
                    'average_price_snapshot' => $lockedItem->average_price_snapshot,
                    'total_amount' => $lockedItem->total_amount,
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
            'allocation_journal_coa_id' => [
                'nullable',
                'integer',
            ],
            'remarks' => [
                'nullable',
                'string',
            ],
        ])->validate();

        $item = Item::query()
            ->findOrFail((int) $data['item_id']);

        $this->validateActiveInventoryItem($item);

        // Resolve Header COA.
        $headerCoaId = $storeRequest->allocation_journal_coa_id !== null
            ? (int) $storeRequest->allocation_journal_coa_id
            : null;

        // Determine whether this item follows the Header default.
        $followsHeader = array_key_exists(
            'allocation_journal_is_default',
            $data
        )
            ? filter_var(
                $data['allocation_journal_is_default'],
                FILTER_VALIDATE_BOOLEAN,
            )
            : null;

        if ($followsHeader === true) {
            // Always use the latest Header COA for default items.
            $allocationCoaId = $headerCoaId;
        } else {
            // Preserve manual COA selection.
            $allocationCoaId = array_key_exists(
                'allocation_journal_coa_id',
                $data
            )
                ? $data['allocation_journal_coa_id']
                : $headerCoaId;
        }

        if ($allocationCoaId !== null && $allocationCoaId !== '') {
            $allocationCoaId = (int) $allocationCoaId;

            $validCoa = ChartOfAccount::query()
                ->whereKey($allocationCoaId)
                ->where('company_id', $storeRequest->company_id)
                ->where('account_type', 'Expense')
                ->where('is_active', true)
                ->exists();

            if (! $validCoa) {
                throw ValidationException::withMessages([
                    'allocation_journal_coa_id' =>
                        'Allocation Journal harus menggunakan COA Expense yang aktif dan berasal dari Company Store Request.',
                ]);
            }
        } else {
            $allocationCoaId = null;
        }

        // Server determines the final default marker.
        $allocationCoaIsDefault = $allocationCoaId === $headerCoaId;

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

        $stock = ItemStock::query()
            ->item((int) $item->id)
            ->warehouse((int) $storeRequest->warehouse_id)
            ->first();

        $availableStock = (float) ($stock?->qty_available ?? 0);
        $qtyOnHandSnapshot = $stock !== null
            ? (float) $stock->qty_on_hand
            : 0;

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
            'qty_on_hand_snapshot' => $qtyOnHandSnapshot,
            'allocation_journal_coa_id' => $allocationCoaId,
            'allocation_journal_is_default' => $allocationCoaIsDefault,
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
            'average_price_snapshot' => $item->average_price_snapshot,
            'total_amount' => $item->total_amount,
            'available_qty_snapshot' => $item->available_qty_snapshot,
            'qty_on_hand_snapshot' => $item->qty_on_hand_snapshot,
            'issued_qty' => $item->issued_qty,
            'allocation_journal_coa_id' => $item->allocation_journal_coa_id,
            'allocation_journal_is_default' => $item->allocation_journal_is_default,
            'remarks' => $item->remarks,
        ];
    }
}