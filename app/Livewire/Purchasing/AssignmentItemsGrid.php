<?php

declare(strict_types=1);

namespace App\Livewire\Purchasing;

use App\Models\AssignmentMaterialRequisition;
use App\Models\AssignmentMaterialRequisitionItem;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;
use Livewire\Attributes\On;
use App\Services\Purchasing\AssignmentMaterialRequisitionService;
use App\Models\TaxMaster;
use Filament\Notifications\Notification;

class AssignmentItemsGrid extends Component
{
    /**
     * Assignment Header.
     */
    public AssignmentMaterialRequisition $assignment;

    /**
     * Read Only Mode.
     */
    public bool $readonly = false;

    /**
     * Assignment Items.
     */
    public Collection $items;

    /**
     * Supplier List.
     */
    public Collection $suppliers;

    /**
     * Tax Master List.
     */
    public Collection $taxes;


    /**
     * Row currently being edited.
     */
    public ?int $editingRow = null;

    /**
     * Selected supplier while editing.
     */
    public array $selectedSupplier = [];

    /**
     * Selected Tax.
     */
    public array $selectedTax = [];    

    /**
     * Assigned Quantity while editing.
     */
    public array $assignedQty = [];

    /**
     * Unit Price while editing.
     */
    public array $unitPrices = [];

    /**
     * Discount Percent while editing.
     */
    public array $discountPercents = [];

    /**
     * Discount Amount while editing.
     */
    public array $discountAmounts = [];

    /**
     * Selected items for Split MR.
     */
    public array $selectedSplitItems = [];

    /**
     * Items blocked from Split because they have PO references.
     */
    public array $splitBlockedItems = [];

    public bool $showSplitQtyModal = false;

    public string $splitQtyInput = '';

    public ?int $splitQtyItemId = null;

    /**
     * Mount Component.
     */
    public function mount(
        AssignmentMaterialRequisition $assignment,
        bool $readonly = false,
    ): void {

        $this->assignment = $assignment;
        $this->readonly = $readonly;

        $this->loadItems();

        $this->suppliers = Supplier::query()
            ->orderBy('supplier_name')
            ->get();

        $this->taxes = TaxMaster::query()
            ->where('is_active', true)
            ->orderBy('tax_name')
            ->get();
    }

    /**
     * Load Assignment Items.
     */
    public function loadItems(): void
    {
        $this->items = $this->assignment
            ->items()
            ->with([
                'purchaseRequisitionItem.item',
                'purchaseRequisitionItem.uom',
                'purchaseRequisitionItem.allocationJournal',
                'supplier',
                'tax',
            ])
            ->orderBy('id')
            ->get();

        // Check PO references, including soft-deleted PO items.
        $itemIds = $this->items
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->splitBlockedItems = [];

        if ($itemIds !== []) {
            $blockedIds = \Illuminate\Support\Facades\DB::table('purchase_order_items')
                ->whereIn('assignment_material_requisition_item_id', $itemIds)
                ->pluck('assignment_material_requisition_item_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            foreach ($blockedIds as $blockedId) {
                $this->splitBlockedItems[$blockedId] =
                    'Item cannot be split because it has been referenced by a Purchase Order.';
            }
        }

        // Remove selections that are no longer eligible.
        foreach (array_keys($this->selectedSplitItems) as $selectedId) {
            $selectedId = (int) $selectedId;

            if (
                ! in_array($selectedId, $itemIds, true)
                || isset($this->splitBlockedItems[$selectedId])
            ) {
                unset($this->selectedSplitItems[$selectedId]);
            }
        }

        foreach ($this->items as $item) {

            $this->assignedQty[$item->id] =
                (float) $item->assigned_qty;

            $this->unitPrices[$item->id] =
                (float) $item->unit_price;

            $this->discountPercents[$item->id] =
                (float) $item->discount_percent;

            $this->discountAmounts[$item->id] =
                (float) $item->discount_amount;

            $this->selectedTax[$item->id] =
                $item->tax_id;

            $this->selectedSupplier[$item->id] =
                $item->supplier_id;
        }

        $this->dispatch(
            'assignment-items-split-selection-updated',
            count: collect($this->selectedSplitItems)
                ->filter(fn ($selected) => (bool) $selected)
                ->count()
        );
    }

    /**
     * Refresh Grid.
     */
    public function refreshGrid(): void
    {
        $this->assignment = $this->assignment->fresh();

        $this->loadItems();
    }

    /**
     * Total Item Count.
     */
    public function getTotalItemsProperty(): int
    {
        return $this->items->count();
    }

    /**
     * Total Requested Qty.
     */
    public function getTotalRequestedQtyProperty(): float
    {
        return (float) $this->items->sum('requested_qty');
    }

    /**
     * Total Assigned Qty.
     */
    public function getTotalAssignedQtyProperty(): float
    {
        return (float) $this->items->sum('assigned_qty');
    }

    /**
     * Total Amount.
     */
    public function getTotalAmountProperty(): float
    {
        return (float) $this->items->sum(
            fn ($item) => (float) $item->grand_total
        );
    }

    /**
     * Grid Editable?
     */
    public function getCanEditProperty(): bool
    {
        return ! $this->readonly
         && $this->assignment->canEdit();
    }

    #[On('assignment-items-split-requested')]
    public function handleSplitRequest(): void
    {
        $this->splitSelectedItems();
    }

    #[On('assignment-items-split-qty-requested')]
    public function handleSplitQtyRequest(): void
    {
        $this->openSplitQtyModal();
    }

    /**
     * Split selected items into a new Assignment Material Requisition.
     */
    public function splitSelectedItems(): void
    {
        if (! $this->canEdit) {
            Notification::make()
                ->danger()
                ->title('Split Not Allowed')
                ->body('This Assignment Material Requisition cannot be edited.')
                ->send();

            return;
        }

        if ($this->editingRow !== null) {
            Notification::make()
                ->warning()
                ->title('Finish Item Editing')
                ->body('Please save or cancel the current item edit before splitting.')
                ->send();

            return;
        }

        $itemIds = collect($this->selectedSplitItems)
            ->filter(fn ($selected) => (bool) $selected)
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (count($itemIds) === 0) {
            Notification::make()
                ->warning()
                ->title('No Items Selected')
                ->body('Please select at least one item to split.')
                ->send();

            return;
        }

        try {
            $newAssignment = app(AssignmentMaterialRequisitionService::class)
                ->splitItems(
                    assignmentId: $this->assignment->id,
                    itemIds: $itemIds,
                );

            $url = \App\Filament\Resources\AssignmentMaterialRequisitionResource\AssignmentMaterialRequisitionResource::getUrl(
                'edit',
                ['record' => $newAssignment],
            );

            Notification::make()
                ->success()
                ->title('Split Successful')
                ->body('A new Assignment Material Requisition has been created.')
                ->send();

            $this->redirect($url);

        } catch (\Illuminate\Auth\Access\AuthorizationException $exception) {
            throw $exception;

        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->danger()
                ->title('Split Failed')
                ->body($exception->getMessage())
                ->send();
        }
    }

    public function updatedSelectedSplitItems(): void
    {
        $selectedCount = collect($this->selectedSplitItems)
            ->filter(fn ($selected) => (bool) $selected)
            ->count();

        $this->dispatch(
            'assignment-items-split-selection-updated',
            count: $selectedCount
        );
    }

    public function openSplitQtyModal(): void
    {
        if (! $this->canEdit) {
        return;
    }

    if ($this->editingRow !== null) {
        Notification::make()
            ->warning()
            ->title('Finish Item Editing')
            ->body('Please save or cancel the current item edit first.')
            ->send();

        return;
    }

    $itemIds = collect($this->selectedSplitItems)
        ->filter(fn ($selected) => (bool) $selected)
        ->keys()
        ->map(fn ($id) => (int) $id)
        ->values()
        ->all();

    if (count($itemIds) !== 1) {
        Notification::make()
            ->warning()
            ->title('Select One Item')
            ->body('Split QTY requires exactly one selected item.')
            ->send();

        return;
    }

    $itemId = $itemIds[0];

    if (isset($this->splitBlockedItems[$itemId])) {
        Notification::make()
            ->danger()
            ->title('Split Not Allowed')
            ->body($this->splitBlockedItems[$itemId])
            ->send();

        return;
    }

    $item = $this->items->firstWhere('id', $itemId);

    if (! $item) {
        return;
    }

    $this->splitQtyItemId = $itemId;
    $this->splitQtyInput = '';
    $this->showSplitQtyModal = true;
    }

    public function closeSplitQtyModal(): void
    {
        $this->showSplitQtyModal = false;
        $this->splitQtyInput = '';
        $this->splitQtyItemId = null;
    }

    public function getSplitQtyPreviewProperty(): array
    {
        $item = $this->items->firstWhere(
            'id',
            $this->splitQtyItemId
        );

        if (! $item) {
            return ['valid' => false];
        }

        $input = trim($this->splitQtyInput);

        $validFormat = preg_match(
            '/^\d+(?:\.\d{1,4})?$/',
            $input
        );

        $splitQty = $validFormat ? (float) $input : 0;

        $requestedQty = (float) $item->requested_qty;
        $assignedQty = (float) $item->assigned_qty;

        $remainingRequested = round(
            $requestedQty - $splitQty,
            4
        );

        $originalAssigned = round(
            min($assignedQty, $remainingRequested),
            4
        );

        $newAssigned = round(
            $assignedQty - $originalAssigned,
            4
        );

        return [
            'valid' => (bool) $validFormat
                && $splitQty > 0
                && $splitQty < $requestedQty,

            'requested' => $requestedQty,
            'assigned' => $assignedQty,
            'split' => $splitQty,

            'original_requested' => $remainingRequested,
            'new_requested' => $splitQty,

            'original_assigned' => $originalAssigned,
            'new_assigned' => $newAssigned,
        ];
    }

    public function confirmSplitQty(): void
    {
        if (! $this->canEdit || ! $this->splitQtyItemId) {
            return;
        }

        if ($this->editingRow !== null) {
            return;
        }

        $preview = $this->splitQtyPreview;

        if (! ($preview['valid'] ?? false)) {
            Notification::make()
                ->warning()
                ->title('Invalid Split Quantity')
                ->body('Please enter a quantity greater than zero and less than the requested quantity.')
                ->send();

            return;
        }

        try {
            app(AssignmentMaterialRequisitionService::class)
                ->splitQuantity(
                    assignmentId: $this->assignment->id,
                    itemId: $this->splitQtyItemId,
                    quantityToSplit: (float) $preview['split'],
                );

            $this->closeSplitQtyModal();

            $this->selectedSplitItems = [];

            $this->dispatch(
                'assignment-items-split-selection-updated',
                count: 0
            );

            $this->refreshGrid();

            Notification::make()
                ->success()
                ->title('Split QTY Successful')
                ->body('The selected AMR item quantity has been split successfully.')
                ->send();

        } catch (\Illuminate\Auth\Access\AuthorizationException $exception) {
            throw $exception;

        } catch (\Illuminate\Validation\ValidationException $exception) {
            Notification::make()
                ->title('Split QTY could not be completed')
                ->body(collect($exception->errors())->flatten()->implode(' '))
                ->danger()
                ->send();

        } catch (\RuntimeException $exception) {
            Notification::make()
                ->title('Split QTY could not be completed')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Find Assignment Item.
     */
    protected function findItem(
        int $itemId,
    ): ?AssignmentMaterialRequisitionItem {
        return AssignmentMaterialRequisitionItem::query()
            ->with([
                'purchaseRequisitionItem.item',
                'purchaseRequisitionItem.uom',
                'purchaseRequisitionItem.allocationJournal',
                'supplier',
            ])
            ->find($itemId);
    }

    /**
     * Start Editing.
     */
    public function editRow(int $itemId): void
    {
        if (! $this->canEdit) {
            return;
        }

        $item = $this->findItem($itemId);

        if (! $item) {
            return;
        }

        $this->editingRow = $item->id;

        $this->selectedSupplier[$item->id] = $item->supplier_id;

        $this->assignedQty[$item->id] =
            (float) $item->assigned_qty;

        $this->unitPrices[$item->id] =
            (float) $item->unit_price;

        $this->discountPercents[$item->id] =
            (float) $item->discount_percent;

        $this->discountAmounts[$item->id] =
            (float) $item->discount_amount;

        $this->selectedTax[$item->id] =
            $item->tax_id;

    }

    public function cancelEdit(): void
    {
        if (! $this->canEdit) {
            return;
        }
        $this->editingRow = null;

        $this->selectedSupplier = [];

        $this->assignedQty = [];

        $this->unitPrices = [];

        $this->discountPercents = [];

        $this->discountAmounts = [];

        $this->selectedTax = [];
    }

    /**
     * Save Supplier Assignment.
     */
    public function updateRow(int $itemId): void
    {
        if (! $this->canEdit) {
            return;
        }


        $assignedQtyInput = $this->assignedQty[$itemId] ?? null;

        if (
            ! is_string($assignedQtyInput)
            && ! is_numeric($assignedQtyInput)
        ) {
            Notification::make()
                ->danger()
                ->title('Invalid Quantity')
                ->body('Please enter a number.')
                ->send();

            return;
        }

        $assignedQtyInput = (string) $assignedQtyInput;

        if (! preg_match('/^\d+(?:\.\d+)?$/', $assignedQtyInput)) {
            Notification::make()
                ->danger()
                ->title('Invalid Quantity')
                ->body('Please enter a number.')
                ->send();

            return;
        }

        $assignedQty = (float) $assignedQtyInput;

        $unitPrice =
            (float) ($this->unitPrices[$itemId] ?? 0);

        $discountPercent =
            (float) ($this->discountPercents[$itemId] ?? 0);

        $discountAmount =
            (float) ($this->discountAmounts[$itemId] ?? 0);

        $supplierId = isset($this->selectedSupplier[$itemId])
            && $this->selectedSupplier[$itemId] !== ''
            ? (int) $this->selectedSupplier[$itemId]
            : null;

        $taxId = isset($this->selectedTax[$itemId])
            && $this->selectedTax[$itemId] !== ''
            ? (int) $this->selectedTax[$itemId]
            : null;

        app(AssignmentMaterialRequisitionService::class)
            ->updateAssignmentItem(
                itemId: $itemId,
                supplierId: $supplierId,
                assignedQty: $assignedQty,
                unitPrice: $unitPrice,
                discountPercent: $discountPercent,
                discountAmount: $discountAmount,
                taxId: $taxId,
            );

        $this->cancelEdit();

        $this->refreshGrid();
    }

    /**
     * Render Component.
     */
    public function render(): View
    {
        return view(
            'components.purchasing.assignment-items-grid',
        );
    }
}