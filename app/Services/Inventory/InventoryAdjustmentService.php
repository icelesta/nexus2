<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\InventoryAdjustment;
use App\Models\InventoryAdjustmentItem;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\TransactionNumbering;
use App\Models\Uom;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Approval\ApprovalTransactionService;
use App\Services\Numbering\NumberingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Illuminate\Support\Facades\Gate;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;

class InventoryAdjustmentService
{
    public function __construct(
        protected NumberingService $numberingService,
        protected ApprovalTransactionService $approvalService,
        protected InventoryAdjustmentAccessService $accessService,
        protected InventoryAdjustmentAuditService $auditService,
    ) {
    }

    /**
     * Create a new Inventory Adjustment draft.
     */
    public function create(array $data): InventoryAdjustment
    {
        $user = $this->authenticatedUser();

        Gate::forUser($user)->authorize(
            'create',
            InventoryAdjustment::class,
        );

        $type = strtoupper(trim((string) ($data['adjustment_type'] ?? '')));

        if (! in_array($type, [
            InventoryAdjustmentItem::TYPE_INCREASE,
            InventoryAdjustmentItem::TYPE_DECREASE,
        ], true)) {
            throw ValidationException::withMessages([
                'adjustment_type' => 'Please select a valid Adjustment Type.',
            ]);
        }

        return DB::transaction(function () use ($data, $user, $type): InventoryAdjustment {
            $warehouseId = (int) ($data['warehouse_id'] ?? 0);
            $departmentId = (int) ($data['department_id'] ?? 0);

            $location = $this->validateLocation(
                warehouseId: $warehouseId,
                departmentId: $departmentId,
                user: $user,
            );

            $costCenter = $this->validateCostCenter(
                costCenterId: $data['cost_center_id'] ?? null,
                companyId: (int) $location['warehouse']->company_id,
                branchId: (int) $location['warehouse']->branch_id,
                departmentId: (int) $location['department']->getKey(),
            );

            $headerCoa = $this->validateAllocationJournalCoa(
                coaId: $data['allocation_journal_coa_id'] ?? null,
                companyId: (int) $location['warehouse']->company_id,
                adjustmentType: $type,
                field: 'allocation_journal_coa_id',
            );

            $number = $this->numberingService->generateCompanyWide(
                TransactionNumbering::DOC_INVENTORY_ADJUSTMENT,
                (int) $location['warehouse']->company_id,
                (int) $location['department']->getKey(),
            );

            $adjustment = InventoryAdjustment::create([
                'adjustment_no' => $number,
                'company_id' => $location['warehouse']->company_id,
                'department_id' => $location['department']->getKey(),
                'cost_center_id' => $costCenter?->getKey(),
                'warehouse_id' => $location['warehouse']->getKey(),
                'adjustment_type' => $type,
                'allocation_journal_coa_id' => $headerCoa->getKey(),
                'adjustment_date' => $data['adjustment_date'] ?? now()->toDateString(),
                'status' => InventoryAdjustment::STATUS_DRAFT,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $user->getKey(),
                'updated_by' => $user->getKey(),
            ]);

            $this->auditService->record(
                adjustment: $adjustment,
                eventType: 'CREATED',
                newValue: $adjustment->only([
                    'adjustment_no',
                    'company_id',
                    'department_id',
                    'cost_center_id',
                    'warehouse_id',
                    'adjustment_type',
                    'allocation_journal_coa_id',
                    'adjustment_date',
                    'status',
                    'remarks',
                ]),
                actorId: (int) $user->getKey(),
            );

            $this->saveItems(
                $adjustment,
                $data['items'] ?? [],
                $user,
            );

            return $adjustment->load(['items.item', 'items.uom', 'warehouse']);
        });
    }

    /**
     * Update a DRAFT Inventory Adjustment.
     */
    public function update(
        int $adjustmentId,
        array $data,
    ): InventoryAdjustment {
        $user = $this->authenticatedUser();

        return DB::transaction(function () use (
            $adjustmentId,
            $data,
            $user,
        ): InventoryAdjustment {
            $adjustment = InventoryAdjustment::query()
                ->lockForUpdate()
                ->findOrFail($adjustmentId);

            Gate::forUser($user)->authorize(
                'update',
                $adjustment,
            );

            if (! $adjustment->canEdit()) {
                throw new RuntimeException(
                    'Only DRAFT Inventory Adjustments can be edited.'
                );
            }

            if (! $this->accessService->canOperateAdjustment($adjustment, $user)) {
                throw new RuntimeException(
                    'You are not authorized to operate this Inventory Adjustment or its Warehouse/Branch is inactive.'
                );
            }

            $type = strtoupper(trim((string) (
                $data['adjustment_type'] ?? $adjustment->adjustment_type
            )));

            if (! in_array($type, [
                InventoryAdjustmentItem::TYPE_INCREASE,
                InventoryAdjustmentItem::TYPE_DECREASE,
            ], true)) {
                throw ValidationException::withMessages([
                    'adjustment_type' => 'Please select a valid Adjustment Type.',
                ]);
            }

            $typeChanged = $type !== $adjustment->adjustment_type;

            if ($typeChanged && ! array_key_exists('items', $data)) {
                throw ValidationException::withMessages([
                    'items' => 'Items must be revalidated when Header Adjustment Type changes.',
                ]);
            }

            $oldHeader = $adjustment->only([
                'department_id',
                'warehouse_id',
                'cost_center_id',
                'adjustment_type',
                'allocation_journal_coa_id',
                'adjustment_date',
                'remarks',
            ]);

            $warehouseId = (int) (
                $data['warehouse_id'] ?? $adjustment->warehouse_id
            );

            $departmentId = (int) (
                $data['department_id'] ?? $adjustment->department_id
            );

            $location = $this->validateLocation(
                $warehouseId,
                $departmentId,
                $user,
            );

            $costCenterId = array_key_exists('cost_center_id', $data)
                ? $data['cost_center_id']
                : $adjustment->cost_center_id;

            $costCenter = $this->validateCostCenter(
                costCenterId: $costCenterId,
                companyId: (int) $location['warehouse']->company_id,
                branchId: (int) $location['warehouse']->branch_id,
                departmentId: (int) $location['department']->getKey(),
            );

            $headerCoa = $this->validateAllocationJournalCoa(
                coaId: $data['allocation_journal_coa_id'] ?? (
                    $typeChanged ? null : $adjustment->allocation_journal_coa_id
                ),
                companyId: (int) $location['warehouse']->company_id,
                adjustmentType: $type,
                field: 'allocation_journal_coa_id',
            );

            $adjustment->fill([
                'company_id' => $location['warehouse']->company_id,
                'department_id' => $location['department']->getKey(),
                'cost_center_id' => $costCenter?->getKey(),
                'warehouse_id' => $location['warehouse']->getKey(),
                'adjustment_type' => $type,
                'allocation_journal_coa_id' => $headerCoa->getKey(),
                'adjustment_date' => $data['adjustment_date']
                    ?? $adjustment->adjustment_date,
                'remarks' => $data['remarks'] ?? $adjustment->remarks,
                'updated_by' => $user->getKey(),
            ]);

            $adjustment->save();

            $newHeader = $adjustment->only([
                'department_id',
                'warehouse_id',
                'cost_center_id',
                'adjustment_type',
                'allocation_journal_coa_id',
                'adjustment_date',
                'remarks',
            ]);

            if ($oldHeader !== $newHeader) {
                $this->auditService->record(
                    adjustment: $adjustment,
                    eventType: 'UPDATED',
                    oldValue: $oldHeader,
                    newValue: $newHeader,
                    actorId: (int) $user->getKey(),
                );
            }

            if (array_key_exists('items', $data)) {
                $this->saveItems(
                    $adjustment,
                    $data['items'],
                    $user,
                );
            }

            return $adjustment->fresh()
                ->load(['items.item', 'items.uom', 'warehouse']);
        });
    }

    /**
     * Submit DRAFT document to the Approval Matrix.
     */

    public function submit(int $adjustmentId): InventoryAdjustment
    {
        $user = $this->authenticatedUser();

        return DB::transaction(function () use (
            $adjustmentId,
            $user,
        ): InventoryAdjustment {
            $adjustment = InventoryAdjustment::query()
                ->lockForUpdate()
                ->with(['items.item', 'items.uom', 'warehouse.branch'])
                ->findOrFail($adjustmentId);

            // Authorization: Submit Inventory Adjustment
            Gate::forUser($user)->authorize(
                'submit',
                $adjustment,
            );

            if (! $adjustment->canSubmit()) {
                throw new RuntimeException(
                    'Inventory Adjustment must be DRAFT and contain at least one item before submission.'
                );
            }

            // Operational access validation:
            // Warehouse and Branch must be active.
            if (! $this->accessService->canOperateAdjustment(
                $adjustment,
                $user,
            )) {
                throw new RuntimeException(
                    'You are not authorized to submit this Inventory Adjustment or its Warehouse/Branch is inactive.'
                );
            }

            $this->validateSubmissionItems($adjustment);

            $master = $this->approvalService->getActiveMaster(
                'INVENTORY_ADJUSTMENT'
            );

            $this->approvalService->validateApproverAvailabilityForDocument(
                $master,
                'INVENTORY_ADJUSTMENT',
            );

            $oldStatus = $adjustment->status;
            $submittedAt = now();

            $adjustment->update([
                'status' => InventoryAdjustment::STATUS_PENDING_APPROVAL,
                'submitted_by' => $user->getKey(),
                'submitted_at' => $submittedAt,
                'updated_by' => $user->getKey(),
            ]);

            $this->approvalService->create(
                documentType: 'INVENTORY_ADJUSTMENT',
                documentId: (int) $adjustment->getKey(),
                documentNo: $adjustment->adjustment_no,
                createdBy: (int) $user->getKey(),
                approvalModule: 'INVENTORY_ADJUSTMENT',
            );

            $this->auditService->record(
                adjustment: $adjustment,
                eventType: 'SUBMITTED',
                oldValue: [
                    'status' => $oldStatus,
                ],
                newValue: [
                    'status' => InventoryAdjustment::STATUS_PENDING_APPROVAL,
                    'submitted_by' => $user->getKey(),
                    'submitted_at' => $submittedAt->toDateTimeString(),
                ],
                actorId: (int) $user->getKey(),
            );

            return $adjustment->fresh()
                ->load(['items.item', 'items.uom', 'warehouse']);
        });
    }


    /**
     * Cancel is intentionally restricted to DRAFT.
     */
    public function cancel(
        int $adjustmentId,
        string $reason,
    ): InventoryAdjustment {
        $user = $this->authenticatedUser();

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Cancellation reason is required.',
            ]);
        }

        return DB::transaction(function () use (
            $adjustmentId,
            $reason,
            $user,
        ): InventoryAdjustment {
            $adjustment = InventoryAdjustment::query()
                ->lockForUpdate()
                ->findOrFail($adjustmentId);

            // Authorization: Cancel Inventory Adjustment
            Gate::forUser($user)->authorize(
                'cancel',
                $adjustment,
            );

            if (! $adjustment->canCancel()) {
                throw new RuntimeException(
                    'Only DRAFT Inventory Adjustments can be cancelled.'
                );
            }

            // Operational access validation:
            // Warehouse and Branch must be active.
            if (! $this->accessService->canOperateAdjustment(
                $adjustment,
                $user,
            )) {
                throw new RuntimeException(
                    'You are not authorized to cancel this Inventory Adjustment or its Warehouse/Branch is inactive.'
                );
            }

            $oldStatus = $adjustment->status;
            $cancelledAt = now();

            $adjustment->update([
                'status' => InventoryAdjustment::STATUS_CANCELLED,
                'cancelled_by' => $user->getKey(),
                'cancelled_at' => $cancelledAt,
                'cancellation_reason' => $reason,
                'updated_by' => $user->getKey(),
            ]);

            $this->auditService->record(
                adjustment: $adjustment,
                eventType: 'CANCELLED',
                oldValue: [
                    'status' => $oldStatus,
                ],
                newValue: [
                    'status' => InventoryAdjustment::STATUS_CANCELLED,
                    'cancellation_reason' => $reason,
                    'cancelled_by' => $user->getKey(),
                    'cancelled_at' => $cancelledAt->toDateTimeString(),
                ],
                reason: $reason,
                actorId: (int) $user->getKey(),
            );

            return $adjustment->fresh()
                ->load(['items.item', 'items.uom', 'warehouse']);
        });
    }

    /**
     * Validate optional Cost Center against the selected location.
     */
    protected function validateCostCenter(
        mixed $costCenterId,
        int $companyId,
        int $branchId,
        int $departmentId,
    ): ?CostCenter {
        if (blank($costCenterId)) {
            return null;
        }

        $costCenter = CostCenter::query()
            ->whereKey($costCenterId)
            ->where('company_id', $companyId)
            ->where('branch_id', $branchId)
            ->where('department_id', $departmentId)
            ->where('is_active', true)
            ->first();

        if (! $costCenter) {
            throw ValidationException::withMessages([
                'cost_center_id' => 'Cost Center must be active and belong to the selected Company, Branch and Department.',
            ]);
        }

        return $costCenter;
    }

    /**
     * Validate Warehouse, Branch, Company and Department consistency.
     */
    protected function validateLocation(
        int $warehouseId,
        int $departmentId,
        User $user,
    ): array {
        $warehouse = Warehouse::query()
            ->with(['company', 'branch'])
            ->whereKey($warehouseId)
            ->where('is_active', true)
            ->first();

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Warehouse does not exist or is inactive.',
            ]);
        }

        $branch = $warehouse->branch;
        $company = $warehouse->company;

        if (
            ! $branch
            || ! $company
            || ! $branch->is_active
            || ! $company->is_active
            || (int) $branch->company_id !== (int) $warehouse->company_id
        ) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Warehouse, Branch or Company is invalid or inactive.',
            ]);
        }

        $department = Department::query()
            ->whereKey($departmentId)
            ->where('is_active', true)
            ->first();

        if (
            ! $department
            || (int) $department->company_id !== (int) $warehouse->company_id
            || (int) $department->branch_id !== (int) $warehouse->branch_id
        ) {
            throw ValidationException::withMessages([
                'department_id' => 'Department must be active and belong to the selected Warehouse Company and Branch.',
            ]);
        }

        if (! $user->isSuperAdmin()) {
            if (
                ! $user->is_active
                || (int) $user->company_id !== (int) $warehouse->company_id
                || (int) $user->branch_id !== (int) $warehouse->branch_id
            ) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'The selected Warehouse is outside your active Company/Branch access.',
                ]);
            }
        }

        return compact('warehouse', 'branch', 'company', 'department');
    }

    /**
     * Save or replace draft detail rows.
     *
     * Audit rows for removed details are retained because the audit table
     * intentionally has no foreign key to adjustment item rows.
     */
    protected function saveItems(
        InventoryAdjustment $adjustment,
        array $items,
        User $user,
    ): void {
        // Filament Repeater may use UUID keys.
        // Normalize its state into a sequential list before processing.
        $items = array_values($items);

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'At least one adjustment item is required.',
            ]);
        }

        $itemIds = [];

        foreach ($items as $index => $row) {
            $itemId = (int) ($row['item_id'] ?? 0);

            if ($itemId <= 0 || in_array($itemId, $itemIds, true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.item_id" => 'Item is required and cannot be duplicated.',
                ]);
            }

            $itemIds[] = $itemId;
        }

        foreach ($adjustment->items()->get() as $oldItem) {
            $this->auditService->record(
                adjustment: $adjustment,
                eventType: 'UPDATED',
                item: $oldItem,
                oldValue: $oldItem->only([
                    'item_id',
                    'uom_id',
                    'adjustment_type',
                    'allocation_journal_coa_id',
                    'quantity',
                    'valuation_method',
                    'unit_cost',
                    'total_cost',
                ]),
                newValue: ['action' => 'REPLACED_IN_DRAFT'],
                actorId: (int) $user->getKey(),
            );
        }

        $adjustment->items()->delete();

        foreach ($items as $index => $row) {
            $item = Item::query()
                ->active()
                ->inventory()
                ->with('baseUom')
                ->find((int) ($row['item_id'] ?? 0));

            if (! $item || ! $item->baseUom || ! $item->baseUom->is_active) {
                throw ValidationException::withMessages([
                    "items.{$index}.item_id" => 'Item must be active, inventory-enabled and have an active Base UOM.',
                ]);
            }

            $uomId = (int) ($row['uom_id'] ?? 0);

            if ($uomId !== (int) $item->base_uom_id) {
                throw ValidationException::withMessages([
                    "items.{$index}.uom_id" => 'Inventory Adjustment must use the Item Base UOM.',
                ]);
            }

            $uom = $item->baseUom;

            $quantity = $this->validateQuantity(
                $row['quantity'] ?? null,
                $uom,
                $index,
            );

            $type = strtoupper(trim((string) $adjustment->adjustment_type));

            $rowType = strtoupper(trim((string) ($row['adjustment_type'] ?? '')));

            if (filled($rowType) && $rowType !== $type) {
                throw ValidationException::withMessages([
                    "items.{$index}.adjustment_type" =>
                        'Item Adjustment Type must match the Header Adjustment Type.',
                ]);
            }

            $itemCoa = $this->validateAllocationJournalCoa(
                coaId: $row['allocation_journal_coa_id']
                    ?? $adjustment->allocation_journal_coa_id,
                companyId: (int) $adjustment->company_id,
                adjustmentType: $type,
                field: "items.{$index}.allocation_journal_coa_id",
            );

            $method = strtoupper(trim((string) ($row['valuation_method'] ?? '')));

            if (! in_array($type, [
                InventoryAdjustmentItem::TYPE_INCREASE,
                InventoryAdjustmentItem::TYPE_DECREASE,
            ], true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.adjustment_type" => 'Invalid Adjustment type.',
                ]);
            }

            if ($type === InventoryAdjustmentItem::TYPE_INCREASE) {
                if (! in_array($method, [
                    InventoryAdjustmentItem::VALUATION_MANUAL_COST,
                    InventoryAdjustmentItem::VALUATION_LATEST_AVERAGE_COST,
                ], true)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.valuation_method" => 'Increase supports MANUAL_COST or LATEST_AVERAGE_COST only.',
                    ]);
                }
            } elseif ($method !== InventoryAdjustmentItem::VALUATION_AVERAGE_COST) {
                throw ValidationException::withMessages([
                    "items.{$index}.valuation_method" => 'Decrease supports AVERAGE_COST only.',
                ]);
            }

            $unitCost = $this->resolveUnitCost(
                $row,
                $method,
                $item,
                $adjustment,
                $index,
            );

            $stock = ItemStock::query()
                ->where('item_id', $item->getKey())
                ->where('warehouse_id', $adjustment->warehouse_id)
                ->first();

            $qtyBefore = (float) ($stock?->qty_on_hand ?? 0);
            $qtyAvailable = (float) ($stock?->qty_available ?? 0);

            if (
                $type === InventoryAdjustmentItem::TYPE_DECREASE
                && $quantity > $qtyAvailable
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Decrease quantity cannot exceed available stock. Reserved stock is protected.',
                ]);
            }

            $qtyAfter = $type === InventoryAdjustmentItem::TYPE_INCREASE
                ? $qtyBefore + $quantity
                : $qtyBefore - $quantity;

            $detail = $adjustment->items()->create([
                'item_id' => $item->getKey(),
                'uom_id' => $uom->getKey(),
                'adjustment_type' => $type,
                'allocation_journal_coa_id' => $itemCoa->getKey(),
                'quantity' => $quantity,
                'valuation_method' => $method,
                'unit_cost' => $unitCost,
                'total_cost' => round($quantity * $unitCost, 4),
                'qty_before' => round($qtyBefore, 4),
                'qty_after' => round($qtyAfter, 4),
                'remarks' => $row['remarks'] ?? null,
                'created_by' => $user->getKey(),
                'updated_by' => $user->getKey(),
            ]);

            $this->auditService->record(
                adjustment: $adjustment,
                eventType: 'CREATED',
                item: $detail,
                newValue: $detail->only([
                    'item_id',
                    'uom_id',
                    'adjustment_type',
                    'allocation_journal_coa_id',
                    'quantity',
                    'valuation_method',
                    'unit_cost',
                    'total_cost',
                    'qty_before',
                    'qty_after',
                    'remarks',
                ]),
                actorId: (int) $user->getKey(),
            );
        }
    }

    /**
     * Validate quantity against Base UOM configuration.
     */
    protected function validateQuantity(
        mixed $value,
        Uom $uom,
        int $index,
    ): float {
        if (! is_numeric($value) || (float) $value <= 0) {
            throw ValidationException::withMessages([
                "items.{$index}.quantity" => 'Quantity must be greater than zero.',
            ]);
        }

        $quantity = (float) $value;
        $decimalPlaces = max(0, min(4, (int) $uom->decimal_places));

        if (! $uom->allow_fraction && floor($quantity) !== $quantity) {
            throw ValidationException::withMessages([
                "items.{$index}.quantity" => 'This Base UOM does not allow fractional quantities.',
            ]);
        }

        if (round($quantity, $decimalPlaces) !== $quantity) {
            throw ValidationException::withMessages([
                "items.{$index}.quantity" => "This Base UOM allows a maximum of {$decimalPlaces} decimal places.",
            ]);
        }

        return round($quantity, 4);
    }

    /**
     * Resolve the draft cost snapshot.
     */
    protected function resolveUnitCost(
        array $row,
        string $method,
        Item $item,
        InventoryAdjustment $adjustment,
        int $index,
    ): float {
        if ($method === InventoryAdjustmentItem::VALUATION_MANUAL_COST) {
            $value = $row['unit_cost'] ?? null;

            if (! is_numeric($value) || (float) $value < 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_cost" => 'Manual unit cost must be zero or greater.',
                ]);
            }

            return round((float) $value, 4);
        }

        $latestAverage = DB::table('inventory_stock_movements')
            ->where('item_id', $item->getKey())
            ->where('warehouse_id', $adjustment->warehouse_id)
            ->whereNotNull('avg_cost_after')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('avg_cost_after');

        if ($latestAverage === null) {
            throw ValidationException::withMessages([
                "items.{$index}.valuation_method" => 'No Average Cost history is available for this Item in the selected Warehouse.',
            ]);
        }

        return round((float) $latestAverage, 4);
    }

    /**
     * Validate details before submission.
     */
    protected function validateSubmissionItems(
        InventoryAdjustment $adjustment,
    ): void {

        $this->validateAllocationJournalCoa(
            coaId: $adjustment->allocation_journal_coa_id,
            companyId: (int) $adjustment->company_id,
            adjustmentType: (string) $adjustment->adjustment_type,
            field: 'allocation_journal_coa_id',
        );

        if ($adjustment->items->isEmpty()) {
            throw new RuntimeException(
                'At least one Adjustment item is required.'
            );
        }

        foreach ($adjustment->items as $item) {
            if (
                ! $item->item
                || ! $item->item->is_active
                || ! $item->item->is_inventory
                || ! $item->uom
                || ! $item->uom->is_active
                || (int) $item->uom_id !== (int) $item->item->base_uom_id
            ) {
                throw new RuntimeException(
                    "Adjustment item [{$item->id}] no longer has a valid active Item/Base UOM."
                );
            }

            if ((float) $item->quantity <= 0) {
                throw new RuntimeException(
                    "Adjustment item [{$item->id}] has an invalid quantity."
                );
            }

            if ((float) $item->unit_cost < 0) {
                throw new RuntimeException(
                    "Adjustment item [{$item->id}] has an invalid unit cost."
                );
            }

            $this->validateAllocationJournalCoa(
                coaId: $item->allocation_journal_coa_id,
                companyId: (int) $adjustment->company_id,
                adjustmentType: (string) $adjustment->adjustment_type,
                field: "items.{$item->id}.allocation_journal_coa_id",
            );
        }
    }

    /**
     * Validate Allocation Journal COA against Company and Adjustment Type.
     */
    protected function validateAllocationJournalCoa(
        mixed $coaId,
        int $companyId,
        string $adjustmentType,
        string $field,
    ): ChartOfAccount {
        $accountType = match ($adjustmentType) {
            InventoryAdjustmentItem::TYPE_INCREASE => 'Inventory',
            InventoryAdjustmentItem::TYPE_DECREASE => 'Expense',
            default => null,
        };

        if (! $accountType || ! is_numeric($coaId) || (int) $coaId <= 0) {
            throw ValidationException::withMessages([
                $field => 'Allocation Journal COA is required and must match the Adjustment Type.',
            ]);
        }

        $coa = ChartOfAccount::query()
            ->whereKey((int) $coaId)
            ->where('company_id', $companyId)
            ->where('account_type', $accountType)
            ->where('is_active', true)
            ->first();

        if (! $coa) {
            throw ValidationException::withMessages([
                $field => "Selected Allocation Journal COA must be active, belong to the selected Company, and have account type {$accountType}.",
            ]);
        }

        return $coa;
    }

    /**
     * Get the authenticated actor.
     */
    protected function authenticatedUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new RuntimeException(
                'Authentication is required for Inventory Adjustment.'
            );
        }

        if (! $user->is_active && ! $user->isSuperAdmin()) {
            throw new RuntimeException(
                'Inactive users cannot operate Inventory Adjustment.'
            );
        }

        return $user;
    }
}
