<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Models\AssignmentDirectMarket;
use App\Models\AssignmentDirectMarketItem;
use App\Models\DirectMarket;
use App\Models\TransactionNumbering;
use App\Services\Numbering\NumberingService;
use App\Services\Approval\ApprovalTransactionService;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

use App\Models\ApprovalTransaction;
use App\Models\ApprovalTransactionStep;
use App\Models\DirectMarketItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\AssignmentDirectMarketDocument;

class AssignmentDirectMarketService
{
    /**
     * Constructor.
     */
    public function __construct(
        protected AssignmentDirectMarket $model,
        protected NumberingService $numberingService,
        protected DatabaseManager $db,
        protected ApprovalTransactionService $approvalTransactionService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE FROM APPROVED DIRECT MARKET
    |--------------------------------------------------------------------------
    */

    /**
     * Create Assignment Direct Market from an approved Direct Market.
     *
     * Workflow:
     *
     * Direct Market L1 Approved
     *        ↓
     * Assignment Direct Market Draft
     *
     * Important:
     *
     * - Does NOT create AMR.
     * - Does NOT modify AMR.
     * - Does NOT create PO.
     * - Does NOT generate PO.
     * - Pricing is handled here, not in Direct Market.
     */
    public function createFromApprovedDirectMarket(
        int $directMarketId,
    ): AssignmentDirectMarket {

        return $this->db->transaction(
            function () use ($directMarketId): AssignmentDirectMarket {

                /*
                |--------------------------------------------------------------------------
                | Load Direct Market
                |--------------------------------------------------------------------------
                */

                $directMarket = DirectMarket::query()
                    ->with([
                        'items.item',
                        'items.uom',
                        'company',
                        'businessUnit',
                        'branch',
                        'department',
                        'costCenter',
                    ])
                    ->lockForUpdate()
                    ->findOrFail($directMarketId);

                /*
                |--------------------------------------------------------------------------
                | Validate DM State
                |--------------------------------------------------------------------------
                */

                if (
                    $directMarket->status
                    !== DirectMarket::STATUS_APPROVED
                ) {
                    throw new RuntimeException(
                        "Direct Market [{$directMarket->dm_no}] "
                        . 'must be Approved before Assignment Direct Market creation.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Validate Items
                |--------------------------------------------------------------------------
                */

                if ($directMarket->items->isEmpty()) {
                    throw new RuntimeException(
                        "Direct Market [{$directMarket->dm_no}] "
                        . 'must have at least one item.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Prevent Duplicate Assignment
                |--------------------------------------------------------------------------
                */

                $existing = $this->model
                    ->newQuery()
                    ->where(
                        'direct_market_id',
                        $directMarket->getKey()
                    )
                    ->latest('id')
                    ->first();

                if ($existing) {
                    return $existing->fresh([
                        'items',
                        'directMarket',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Authenticated User
                |--------------------------------------------------------------------------
                */

                $userId = Auth::id();

                if ($userId === null) {
                    throw new RuntimeException(
                        'Authenticated user is required to create Assignment Direct Market.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Generate ADM Number
                |--------------------------------------------------------------------------
                */

                $documentNumber = $this->numberingService->generate(
                    documentType:
                        TransactionNumbering::DOC_ASSIGNMENT_DIRECT_MARKET,

                    companyId:
                        (int) $directMarket->company_id,

                    businessUnitId:
                        $directMarket->business_unit_id !== null
                            ? (int) $directMarket->business_unit_id
                            : null,

                    branchId:
                        $directMarket->branch_id !== null
                            ? (int) $directMarket->branch_id
                            : null,

                    departmentId:
                        $directMarket->department_id !== null
                            ? (int) $directMarket->department_id
                            : null,
                );

                /*
                |--------------------------------------------------------------------------
                | Create ADM Header
                |--------------------------------------------------------------------------
                */

                $assignment = $this->model->create([

                    'document_no' =>
                        $documentNumber,

                    'document_date' =>
                        today(),

                    /*
                    |--------------------------------------------------------------------------
                    | Source
                    |--------------------------------------------------------------------------
                    */

                    'direct_market_id' =>
                        $directMarket->getKey(),

                    /*
                    |--------------------------------------------------------------------------
                    | Header Snapshot
                    |--------------------------------------------------------------------------
                    */

                    'company_id' =>
                        $directMarket->company_id,

                    'business_unit_id' =>
                        $directMarket->business_unit_id,

                    'branch_id' =>
                        $directMarket->branch_id,

                    'department_id' =>
                        $directMarket->department_id,

                    'cost_center_id' =>
                        $directMarket->cost_center_id,

                    'warehouse_id' =>
                        $directMarket->warehouse_id,

                    'delivery_location' =>
                        $directMarket->delivery_location,

                    'reference_no' =>
                        $directMarket->reference_no,

                    'request_date' =>
                        $directMarket->request_date,

                    'required_date' =>
                        $directMarket->required_date,

                    'requester_id' =>
                        $directMarket->requester_id,

                    /*
                    |--------------------------------------------------------------------------
                    | Assignment
                    |--------------------------------------------------------------------------
                    */

                    'assigned_to' =>
                        null,

                    'assigned_by' =>
                        $userId,

                    'assigned_at' =>
                        now(),

                    /*
                    |--------------------------------------------------------------------------
                    | Workflow
                    |--------------------------------------------------------------------------
                    */

                    'status' =>
                        AssignmentDirectMarket::STATUS_DRAFT,

                    /*
                    |--------------------------------------------------------------------------
                    | Remarks
                    |--------------------------------------------------------------------------
                    */

                    'remarks' =>
                        'Automatically generated from Direct Market '
                        . $directMarket->dm_no,

                    /*
                    |--------------------------------------------------------------------------
                    | Audit
                    |--------------------------------------------------------------------------
                    */

                    'created_by' =>
                        $userId,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Copy DM Items
                |--------------------------------------------------------------------------
                */

                foreach ($directMarket->items as $directMarketItem) {

                    $this->createAssignmentItem(
                        $assignment,
                        $directMarketItem,
                        $userId,
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Return Fresh Assignment
                |--------------------------------------------------------------------------
                */

                return $assignment->fresh([
                    'items',
                    'directMarket',
                ]);
            }
        );
    }


    /**
     * Split selected ADM items into a new DM and ADM.
     *
     * The new DM inherits the approved Level 1 snapshot.
     * The new ADM starts from Draft.
     * Existing ADM item IDs and commercial values are preserved.
     */
    public function splitItems(
        int $assignmentId,
        array $itemIds,
    ): AssignmentDirectMarket {

        return $this->db->transaction(function () use (
            $assignmentId,
            $itemIds,
        ): AssignmentDirectMarket {

            /*
            |--------------------------------------------------------------------------
            | Lock Source ADM
            |--------------------------------------------------------------------------
            */

            $assignment = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            $actorId = Auth::id();

            if ($actorId === null) {
                throw new RuntimeException(
                    'Authenticated user is required to split Assignment Direct Market.'
                );
            }

            Gate::authorize('update', $assignment);

            /*
            |--------------------------------------------------------------------------
            | Validate Selected IDs
            |--------------------------------------------------------------------------
            */

            if ($itemIds === []) {
                throw ValidationException::withMessages([
                    'items' => 'Select at least one item to split.',
                ]);
            }

            foreach ($itemIds as $itemId) {
                if (! is_numeric($itemId) || (int) $itemId <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Invalid Assignment Direct Market item selection.',
                    ]);
                }
            }

            $selectedIds = collect($itemIds)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            if ($selectedIds->count() !== count($itemIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Duplicate item selection is not allowed.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Lock Source ADM Items
            |--------------------------------------------------------------------------
            */

            $sourceItems = AssignmentDirectMarketItem::query()
                ->where('assignment_direct_market_id', $assignment->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $selectedItems = $sourceItems->whereIn('id', $selectedIds->all());

            if ($selectedItems->count() !== $selectedIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected items do not belong to this assignment.',
                ]);
            }

            if (
                $sourceItems->count() - $selectedItems->count() < 1
            ) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must remain in the original assignment.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Lock Source DM
            |--------------------------------------------------------------------------
            */

            $directMarket = DirectMarket::query()
                ->lockForUpdate()
                ->findOrFail($assignment->direct_market_id);

            if ($directMarket->status !== DirectMarket::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'items' => 'Source Direct Market must be Approved before splitting.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Block Items Referenced by Receiving Records
            |--------------------------------------------------------------------------
            |
            | Query the database table directly to include soft-deleted
            | Goods Receipt Items.
            |
            */

            $referencedItemIds = $this->db
                ->table('goods_receipt_items')
                ->whereIn(
                    'assignment_direct_market_item_id',
                    $selectedIds->all(),
                )
                ->pluck('assignment_direct_market_item_id')
                ->unique()
                ->values();

            if ($referencedItemIds->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Selected items cannot be split because they have been referenced by a Receiving Record.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Lock Source DM Approval Transaction
            |--------------------------------------------------------------------------
            */

            $sourceApproval = ApprovalTransaction::query()
                ->where('document_type', TransactionNumbering::DOC_DIRECT_MARKET)
                ->where('document_id', $directMarket->id)
                ->where('status', 'APPROVED')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (
                ! $sourceApproval
                || ! $sourceApproval->submitted_at
                || ! $sourceApproval->completed_at
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Approved Level 1 Direct Market approval history could not be found.',
                ]);
            }

            $sourceApprovalStep = ApprovalTransactionStep::query()
                ->where(
                    'approval_transaction_id',
                    $sourceApproval->id,
                )
                ->where('approval_level', 1)
                ->where('status', 'APPROVED')
                ->lockForUpdate()
                ->first();

            if (
                ! $sourceApprovalStep
                || ! $sourceApprovalStep->acted_at
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Approved Level 1 snapshot is incomplete and cannot be inherited.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Generate New DM Number
            |--------------------------------------------------------------------------
            */

            $dmNumber = $this->numberingService->generate(
                documentType: TransactionNumbering::DOC_DIRECT_MARKET,
                companyId: (int) $directMarket->company_id,
                businessUnitId: $directMarket->business_unit_id !== null
                    ? (int) $directMarket->business_unit_id
                    : null,
                branchId: $directMarket->branch_id !== null
                    ? (int) $directMarket->branch_id
                    : null,
                departmentId: $directMarket->department_id !== null
                    ? (int) $directMarket->department_id
                    : null,
            );

            /*
            |--------------------------------------------------------------------------
            | Create New DM Header
            |--------------------------------------------------------------------------
            */

            $newDirectMarket = DirectMarket::query()->create([
                'uuid' => (string) Str::uuid(),
                'dm_no' => $dmNumber,

                'company_id' => $directMarket->company_id,
                'business_unit_id' => $directMarket->business_unit_id,
                'branch_id' => $directMarket->branch_id,
                'department_id' => $directMarket->department_id,
                'cost_center_id' => $directMarket->cost_center_id,
                'warehouse_id' => $directMarket->warehouse_id,

                'allocation_journal_id' => $directMarket->allocation_journal_id,
                'currency_id' => $directMarket->currency_id,

                'material_type' => $directMarket->material_type,
                'delivery_location' => $directMarket->delivery_location,
                'reference_no' => $directMarket->reference_no,
                'remarks' => $directMarket->remarks,

                'request_date' => $directMarket->request_date,
                'required_date' => $directMarket->required_date,
                'requester_id' => $directMarket->requester_id,

                'status' => DirectMarket::STATUS_APPROVED,
                'submitted_by' => $directMarket->submitted_by,

                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Create Inherited DM Approval Transaction
            |--------------------------------------------------------------------------
            |
            | Level 1 is inherited as APPROVED.
            | No pending Level 2 DM step is created.
            |
            */

            $newApproval = ApprovalTransaction::query()->create([
                'approval_master_id' => $sourceApproval->approval_master_id,
                'document_type' => TransactionNumbering::DOC_DIRECT_MARKET,
                'document_id' => $newDirectMarket->id,
                'document_no' => $newDirectMarket->dm_no,
                'current_level' => 1,
                'status' => 'APPROVED',
                'submitted_at' => $sourceApproval->submitted_at,
                'completed_at' => $sourceApproval->completed_at,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            ApprovalTransactionStep::query()->create([
                'approval_transaction_id' => $newApproval->id,
                'approval_master_step_id' => $sourceApprovalStep->approval_master_step_id,
                'approval_level' => 1,
                'role_id' => $sourceApprovalStep->role_id,
                'role_code' => $sourceApprovalStep->role_code,
                'role_name' => $sourceApprovalStep->role_name,
                'approved_by' => $sourceApprovalStep->approved_by,
                'status' => 'APPROVED',
                'action' => $sourceApprovalStep->action,
                'acted_at' => $sourceApprovalStep->acted_at,
                'remarks' => $sourceApprovalStep->remarks,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Generate New ADM Number
            |--------------------------------------------------------------------------
            */

            $admNumber = $this->numberingService->generate(
                documentType: TransactionNumbering::DOC_ASSIGNMENT_DIRECT_MARKET,
                companyId: (int) $directMarket->company_id,
                businessUnitId: $directMarket->business_unit_id !== null
                    ? (int) $directMarket->business_unit_id
                    : null,
                branchId: $directMarket->branch_id !== null
                    ? (int) $directMarket->branch_id
                    : null,
                departmentId: $directMarket->department_id !== null
                    ? (int) $directMarket->department_id
                    : null,
            );

            /*
            |--------------------------------------------------------------------------
            | Create New ADM Header
            |--------------------------------------------------------------------------
            */

            $newAssignment = $this->model->create([
                'document_no' => $admNumber,
                'document_date' => today(),

                'direct_market_id' => $newDirectMarket->id,

                'company_id' => $directMarket->company_id,
                'business_unit_id' => $directMarket->business_unit_id,
                'branch_id' => $directMarket->branch_id,
                'department_id' => $directMarket->department_id,
                'warehouse_id' => $directMarket->warehouse_id,
                'cost_center_id' => $directMarket->cost_center_id,

                'delivery_location' => $directMarket->delivery_location,
                'reference_no' => $directMarket->reference_no,
                'request_date' => $directMarket->request_date,
                'required_date' => $directMarket->required_date,

                'shipping_address_id' => $assignment->shipping_address_id,
                'payment_instruction' => $assignment->payment_instruction,

                'requester_id' => $directMarket->requester_id,

                'assigned_to' => null,
                'assigned_by' => $actorId,
                'assigned_at' => now(),

                'status' => AssignmentDirectMarket::STATUS_DRAFT,

                'remarks' => $assignment->remarks,
                'created_by' => $actorId,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Create New DM Items and Relink Existing ADM Items
            |--------------------------------------------------------------------------
            */

            foreach ($selectedItems as $item) {

                $sourceDmItem = DirectMarketItem::query()
                    ->where('direct_market_id', $directMarket->id)
                    ->where('id', $item->direct_market_item_id)
                    ->lockForUpdate()
                    ->first();

                if (! $sourceDmItem) {
                    throw ValidationException::withMessages([
                        'items' => "Source Direct Market Item for ADM Item {$item->id} could not be found.",
                    ]);
                }

                $newDmItem = DirectMarketItem::query()->create([
                    'uuid' => (string) Str::uuid(),

                    'direct_market_id' => $newDirectMarket->id,

                    'item_id' => $sourceDmItem->item_id,
                    'uom_id' => $sourceDmItem->uom_id,
                    'qty' => $sourceDmItem->qty,
                    'unit_price' => $sourceDmItem->unit_price,

                    'required_date' => $sourceDmItem->required_date,
                    'allocation_journal_id' => $sourceDmItem->allocation_journal_id,
                    'delivery_location' => $sourceDmItem->delivery_location,
                    'remarks' => $sourceDmItem->remarks,

                    'status' => DirectMarketItem::STATUS_APPROVED,
                    'is_split_item' => true,
                    'created_by' => $actorId,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Move Existing ADM Item
                |--------------------------------------------------------------------------
                |
                | Preserve its ID, snapshots and commercial values.
                |
                */

                $item->assignment_direct_market_id = $newAssignment->id;
                $item->direct_market_item_id = $newDmItem->id;
                $item->status = AssignmentDirectMarketItem::STATUS_DRAFT;
                $item->approval_status = AssignmentDirectMarketItem::APPROVAL_PENDING;
                $item->is_split_item = true;
                $item->updated_by = $actorId;
                $item->save();

                /*
                |--------------------------------------------------------------------------
                | Soft Delete Source DM Item
                |--------------------------------------------------------------------------
                |
                | The replacement DM item has been created and the ADM item
                | has been successfully relinked. Retire the original DM item.
                |
                */

                $sourceDmItem->updated_by = $actorId;
                $sourceDmItem->deleted_by = $actorId;
                $sourceDmItem->save();

                $sourceDmItem->delete();                
            }

            /*
            |--------------------------------------------------------------------------
            | Copy Supporting Document Records
            |--------------------------------------------------------------------------
            |
            | Physical files are not duplicated.
            |
            */

            $sourceDocuments = $assignment->documents()
                ->orderBy('id')
                ->get();

            foreach ($sourceDocuments as $document) {
                AssignmentDirectMarketDocument::query()->create([
                    'assignment_direct_market_id' => $newAssignment->id,
                    'file_name' => $document->file_name,
                    'file_path' => $document->file_path,
                    'file_size' => $document->file_size,
                    'document_type' => $document->document_type,
                    'uploaded_by' => $document->uploaded_by,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Return New ADM
            |--------------------------------------------------------------------------
            */

            return $newAssignment->fresh([
                'items',
                'directMarket',
                'documents',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE ASSIGNMENT ITEM
    |--------------------------------------------------------------------------
    */

    /**
     * Create Assignment DM item from Direct Market item.
     *
     * Pricing starts at zero and is resolved in Assignment DM.
     */
    protected function createAssignmentItem(
        AssignmentDirectMarket $assignment,
        $directMarketItem,
        ?int $userId,
    ): AssignmentDirectMarketItem {

        $item =
            $directMarketItem->item;

        $uom =
            $directMarketItem->uom;

        return $assignment->items()->create([

            /*
            |--------------------------------------------------------------------------
            | Source
            |--------------------------------------------------------------------------
            */

            'direct_market_item_id' =>
                $directMarketItem->getKey(),

            /*
            |--------------------------------------------------------------------------
            | Item Snapshot
            |--------------------------------------------------------------------------
            */

            'item_id' =>
                $directMarketItem->item_id,

            'item_code' =>
                $item?->item_code,

            'item_name' =>
                $item?->item_name,

            /*
            |--------------------------------------------------------------------------
            | Description
            |--------------------------------------------------------------------------
            */

            'item_description' =>
                $directMarketItem->remarks,

            'specification' =>
                null,

            /*
            |--------------------------------------------------------------------------
            | UOM Snapshot
            |--------------------------------------------------------------------------
            */

            'uom_id' =>
                $directMarketItem->uom_id,

            'uom_code' =>
                $uom?->uom_code,

            'uom_name' =>
                $uom?->uom_name,

            /*
            |--------------------------------------------------------------------------
            | Quantity
            |--------------------------------------------------------------------------
            */

            'requested_qty' =>
                $directMarketItem->qty,

            'assigned_qty' =>
                $directMarketItem->qty,

            /*
            |--------------------------------------------------------------------------
            | Delivery
            |--------------------------------------------------------------------------
            */

            'required_date' =>
                $directMarketItem->required_date
                ?? $assignment->required_date,

            'delivery_location' =>
                $directMarketItem->delivery_location
                ?? $assignment->delivery_location,

            /*
            |--------------------------------------------------------------------------
            | Supplier
            |--------------------------------------------------------------------------
            */

            'supplier_id' =>
                null,

            /*
            |--------------------------------------------------------------------------
            | Pricing
            |--------------------------------------------------------------------------
            |
            | Pricing belongs to Assignment DM.
            |
            */

            'unit_price' =>
                0.00,

            'quotation_number' =>
                null,

            'quotation_date' =>
                null,

            'lead_time_days' =>
                null,

            'delivery_date' =>
                null,

            /*
            |--------------------------------------------------------------------------
            | Discount
            |--------------------------------------------------------------------------
            */

            'discount_percent' =>
                0.00,

            'discount_amount' =>
                0.00,

            /*
            |--------------------------------------------------------------------------
            | Tax
            |--------------------------------------------------------------------------
            */

            'tax_id' =>
                null,

            'tax_name' =>
                null,

            'tax_percent' =>
                0.00,

            'tax_amount' =>
                0.00,

            /*
            |--------------------------------------------------------------------------
            | Amount
            |--------------------------------------------------------------------------
            */

            'gross_amount' =>
                0.00,

            'net_amount' =>
                0.00,

            'line_total' =>
                0.00,

            'grand_total' =>
                0.00,

            /*
            |--------------------------------------------------------------------------
            | Supplier Selection
            |--------------------------------------------------------------------------
            */

            'is_selected_supplier' =>
                false,

            /*
            |--------------------------------------------------------------------------
            | Notes
            |--------------------------------------------------------------------------
            */

            'buyer_notes' =>
                null,

            'remarks' =>
                $directMarketItem->remarks,

            /*
            |--------------------------------------------------------------------------
            | Workflow
            |--------------------------------------------------------------------------
            */

            'status' =>
                AssignmentDirectMarketItem::STATUS_DRAFT,

            'approval_status' =>
                AssignmentDirectMarketItem::APPROVAL_PENDING,

            /*
            |--------------------------------------------------------------------------
            | Audit
            |--------------------------------------------------------------------------
            */

            'created_by' =>
                $userId,
        ]);
    }


    /**
     * Submit Assignment Direct Market.
     *
     * ADM Workflow:
     *
     * Updated
     *   ↓
     * Submit
     *   ↓
     * Waiting Approval
     *   ↓
     * DM-APPROVAL
     *   ├── Level 1 : Dept Head
     *   └── Level 2 : Purchasing SPV
     *
     * ADM does not perform approval itself.
     * Approval is handled by the approval workspace.
     */
    public function submit(
        int $assignmentId,
    ): AssignmentDirectMarket {

        return $this->db->transaction(
            function () use ($assignmentId): AssignmentDirectMarket {

                /*
                |--------------------------------------------------------------------------
                | Load ADM
                |--------------------------------------------------------------------------
                */

                $assignment = $this->model
                    ->newQuery()
                    ->lockForUpdate()
                    ->with([
                        'items',
                        'directMarket',
                    ])
                    ->findOrFail($assignmentId);

                /*
                |--------------------------------------------------------------------------
                | Validate Status
                |--------------------------------------------------------------------------
                |
                | ADM can only be submitted after it has
                | been updated.
                |
                */

                if (
                    $assignment->status
                    !== AssignmentDirectMarket::STATUS_UPDATED
                ) {
                    throw new RuntimeException(
                        "Assignment Direct Market [{$assignment->document_no}] "
                        . 'can only be submitted while in Updated status.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Validate Items
                |--------------------------------------------------------------------------
                */

                if ($assignment->items->isEmpty()) {
                    throw new RuntimeException(
                        "Assignment Direct Market [{$assignment->document_no}] "
                        . 'must have at least one item before submission.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Validate Assigned Quantity
                |--------------------------------------------------------------------------
                */

                foreach ($assignment->items as $item) {

                    if (
                        (float) $item->assigned_qty <= 0
                    ) {
                        throw new RuntimeException(
                            "Assignment Direct Market [{$assignment->document_no}] "
                            . 'contains an item with invalid assigned quantity.'
                        );
                    }

                    if (
                        (float) $item->assigned_qty
                        >
                        (float) $item->requested_qty
                    ) {
                        throw new RuntimeException(
                            "Assignment Direct Market [{$assignment->document_no}] "
                            . 'contains assigned quantity greater than requested quantity.'
                        );
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Validate Supplier
                |--------------------------------------------------------------------------
                */

                if (blank($item->supplier_id)) {
                    throw new RuntimeException(
                        "Assignment Direct Market [{$assignment->document_no}] "
                        . 'contains an item without a supplier.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Validate Unit Price
                |--------------------------------------------------------------------------
                */

                if ((float) $item->unit_price <= 0) {
                    throw new RuntimeException(
                        "Assignment Direct Market [{$assignment->document_no}] "
                        . 'contains an item without a valid unit price.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Authenticated User
                |--------------------------------------------------------------------------
                */

                $userId = Auth::id();

                if ($userId === null) {
                    throw new RuntimeException(
                        'Authenticated user is required to submit Assignment Direct Market.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | CREATE ADM APPROVAL TRANSACTION
                |--------------------------------------------------------------------------
                |
                | ADM has its own approval transaction.
                |
                | Transaction identity:
                |
                |   ASSIGNMENT_DIRECT_MARKET : ADM ID
                |
                | Approval master:
                |
                |   DM-APPROVAL / DIRECT_MARKET
                |
                | IMPORTANT:
                |
                | Do NOT reuse the original Direct Market transaction.
                |
                */

                $this->approvalTransactionService->create(
                    'ASSIGNMENT_DIRECT_MARKET',
                    (int) $assignment->getKey(),
                    $assignment->document_no,
                    $userId,
                    2,
                    'DIRECT_MARKET',
                );

                $assignment->update([
                    'status' => AssignmentDirectMarket::STATUS_WAITING_APPROVAL,
                    'updated_by' => $userId,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Return Fresh ADM
                |--------------------------------------------------------------------------
                */

                return $assignment->fresh([
                    'items',
                    'directMarket',
                ]);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    /**
     * Update Assignment Direct Market.
     *
     * Kept intentionally small.
     *
     * UI/Form layer can validate individual fields.
     * This service prevents editing submitted/approved records.
     */
    public function update(
        int $assignmentId,
        array $data,
    ): AssignmentDirectMarket {

        return $this->db->transaction(
            function () use (
                $assignmentId,
                $data,
            ): AssignmentDirectMarket {

                $assignment = $this->model
                    ->newQuery()
                    ->lockForUpdate()
                    ->findOrFail($assignmentId);

                    if (
                        ! in_array(
                            $assignment->status,
                            [
                                AssignmentDirectMarket::STATUS_DRAFT,
                                AssignmentDirectMarket::STATUS_UPDATED,
                            ],
                            true
                        )
                    ) {
                    throw new RuntimeException(
                        "Assignment Direct Market [{$assignment->document_no}] "
                        . 'can only be updated while in Draft status.'
                    );
                }

                $userId = Auth::id();

                if ($userId === null) {
                    throw new RuntimeException(
                        'Authenticated user is required to update Assignment Direct Market.'
                    );
                }

                $allowed = [

                    'assigned_to',
                    'remarks',
                ];

                $payload = [];

                foreach ($allowed as $field) {

                    if (
                        array_key_exists(
                            $field,
                            $data
                        )
                    ) {
                        $payload[$field] =
                            $data[$field];
                    }
                }

                if (! empty($payload)) {

                    $payload['updated_by'] =
                        $userId;

                    $assignment->update(
                        $payload
                    );
                }

                return $assignment->fresh([
                    'items',
                    'directMarket',
                ]);
            }
        );
    }

    /**
     * Split the requested quantity of one ADM item into a new row
     * within the same Assignment Direct Market.
     *
     * Requested quantity is divided between the original and new row.
     * Assigned quantity is preserved and allocated without exceeding
     * either row's requested quantity.
     */
    public function splitQuantity(
        int $assignmentId,
        int $itemId,
        float $quantityToSplit,
    ): AssignmentDirectMarketItem {

        return $this->db->transaction(function () use (
            $assignmentId,
            $itemId,
            $quantityToSplit,
        ): AssignmentDirectMarketItem {

            // Lock ADM header.
            $assignment = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            Gate::authorize('update', $assignment);

            $userId = Auth::id();

            if ($userId === null) {
                throw new RuntimeException(
                    'Authenticated user is required to split ADM quantity.'
                );
            }

            if (! in_array(
                $assignment->status,
                [
                    AssignmentDirectMarket::STATUS_DRAFT,
                    AssignmentDirectMarket::STATUS_UPDATED,
                ],
                true
            )) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Split QTY is only available when ADM is Draft or Updated.',
                ]);
            }

            // Lock the selected ADM item and ensure it belongs to this ADM.
            $item = AssignmentDirectMarketItem::query()
                ->where('assignment_direct_market_id', $assignment->id)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $requestedQty = round((float) $item->requested_qty, 4);
            $assignedQty = round((float) $item->assigned_qty, 4);
            $splitQty = round($quantityToSplit, 4);

            if (! is_finite($quantityToSplit) || $splitQty <= 0) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Quantity to split must be greater than zero.',
                ]);
            }

            if ($requestedQty <= 0 || $splitQty >= $requestedQty) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Split quantity must be less than the original requested quantity.',
                ]);
            }

            if ($assignedQty < 0 || $assignedQty > $requestedQty) {
                throw ValidationException::withMessages([
                    'splitQty' => 'The existing assigned quantity is invalid. Please review this item first.',
                ]);
            }

            // Block items already referenced by Goods Receipt,
            // including soft-deleted Goods Receipt Items.
            $hasReceivingRecord = $this->db
                ->table('goods_receipt_items')
                ->where('assignment_direct_market_item_id', $item->id)
                ->exists();

            if ($hasReceivingRecord) {
                throw ValidationException::withMessages([
                    'splitQty' => 'This item cannot be split because it has been referenced by a Receiving Record.',
                ]);
            }

            /*
             * Quantity allocation — Option B.
             *
             * Example:
             * Requested 10, Assigned 6, Split 5
             * Original: Requested 5, Assigned 5
             * New:      Requested 5, Assigned 1
             */
            $remainingRequestedQty = round(
                $requestedQty - $splitQty,
                4
            );

            $originalAssignedQty = round(
                min($assignedQty, $remainingRequestedQty),
                4
            );

            $newAssignedQty = round(
                $assignedQty - $originalAssignedQty,
                4
            );

            /*
             * Recalculate original row amounts.
             *
             * Preserve the existing discount allocation proportionally
             * to the remaining assigned quantity.
             */
            $unitPrice = (float) $item->unit_price;
            $oldDiscountAmount = (float) $item->discount_amount;
            $taxPercent = (float) $item->tax_percent;

            $discountRatio = $assignedQty > 0
                ? $originalAssignedQty / $assignedQty
                : 0;

            $grossAmount = round(
                $originalAssignedQty * $unitPrice,
                2
            );

            $discountAmount = round(
                min(
                    $grossAmount,
                    max(0, $oldDiscountAmount * $discountRatio)
                ),
                2
            );

            $discountPercent = $grossAmount > 0
                ? round(($discountAmount / $grossAmount) * 100, 2)
                : 0;

            $netAmount = round(
                max(0, $grossAmount - $discountAmount),
                2
            );

            $taxAmount = round(
                $netAmount * ($taxPercent / 100),
                2
            );

            $lineTotal = round(
                $netAmount + $taxAmount,
                2
            );

            // Update original row.
            $item->update([
                'requested_qty' => $remainingRequestedQty,
                'assigned_qty' => $originalAssignedQty,

                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,

                'gross_amount' => $grossAmount,
                'net_amount' => $netAmount,
                'tax_amount' => $taxAmount,
                'line_total' => $lineTotal,
                'grand_total' => $lineTotal,

                'updated_by' => $userId,
            ]);

            // Create a separate ADM item row with independent commercial data.
            $newItem = $assignment->items()->create([
                // Source and item identity.
                'direct_market_item_id' => $item->direct_market_item_id,
                'item_id' => $item->item_id,
                'item_code' => $item->item_code,
                'item_name' => $item->item_name,
                'item_description' => $item->item_description,
                'specification' => $item->specification,

                // UOM snapshot.
                'uom_id' => $item->uom_id,
                'uom_code' => $item->uom_code,
                'uom_name' => $item->uom_name,

                // Quantity.
                'requested_qty' => $splitQty,
                'assigned_qty' => $newAssignedQty,

                // Delivery snapshot.
                'required_date' => $item->required_date,
                'delivery_location' => $item->delivery_location,

                // Independent supplier and commercial data.
                'supplier_id' => null,
                'unit_price' => 0,
                'quotation_number' => null,
                'quotation_date' => null,
                'lead_time_days' => null,
                'delivery_date' => null,

                'discount_percent' => 0,
                'discount_amount' => 0,

                'tax_id' => null,
                'tax_name' => null,
                'tax_percent' => 0,
                'tax_amount' => 0,

                'gross_amount' => 0,
                'net_amount' => 0,
                'line_total' => 0,
                'grand_total' => 0,

                'is_selected_supplier' => false,

                // Preserve descriptive notes.
                'buyer_notes' => $item->buyer_notes,
                'remarks' => $item->remarks,

                // New split row.
                'status' => AssignmentDirectMarketItem::STATUS_DRAFT,
                'approval_status' => AssignmentDirectMarketItem::APPROVAL_PENDING,
                'is_split_item' => true,

                // Audit.
                'created_by' => $userId,
                'updated_by' => null,
            ]);

            // Match existing ADM update behavior: Draft -> Updated.
            if ($assignment->status === AssignmentDirectMarket::STATUS_DRAFT) {
                $assignment->update([
                    'status' => AssignmentDirectMarket::STATUS_UPDATED,
                    'updated_by' => $userId,
                ]);
            }

            return $newItem->fresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ITEM PRICING
    |--------------------------------------------------------------------------
    */

    /**
     * Update Assignment Direct Market Item pricing.
     *
     * ADM pricing is calculated independently from AMR.
     *
     * Formula:
     * Gross      = Unit Price × Assigned Qty
     * Discount   = Unit Price × Discount %
     * Net        = (Unit Price - Discount Amount) × Assigned Qty
     * Tax        = Net × Tax %
     * Line Total = Net + Tax
     */
    public function updateItemPricing(
        int $itemId,
        array $data,
    ): AssignmentDirectMarketItem {

        return $this->db->transaction(
            function () use (
                $itemId,
                $data,
            ): AssignmentDirectMarketItem {

                $item = AssignmentDirectMarketItem::query()
                    ->lockForUpdate()
                    ->findOrFail($itemId);

                $assignment = $item->assignmentDirectMarket;

                if (! $assignment) {
                    throw new RuntimeException(
                        "Assignment Direct Market Item [{$itemId}] "
                        . 'is not linked to an Assignment Direct Market.'
                    );
                }

                if (
                    ! in_array(
                        $assignment->status,
                        [
                            AssignmentDirectMarket::STATUS_DRAFT,
                            AssignmentDirectMarket::STATUS_UPDATED,
                        ],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        "Assignment Direct Market [{$assignment->document_no}] "
                        . 'must be in Draft or Updated status before submission.'
                    );
                }

                $userId = Auth::id();

                if ($userId === null) {
                    throw new RuntimeException(
                        'Authenticated user is required to update Assignment Direct Market Item.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | INPUT VALUES
                |--------------------------------------------------------------------------
                */

                $assignedQty =
                    array_key_exists(
                        'assigned_qty',
                        $data
                    )
                    ? (float) $data['assigned_qty']
                    : (float) $item->assigned_qty;

                $unitPrice =
                    array_key_exists(
                        'unit_price',
                        $data
                    )
                    ? (float) $data['unit_price']
                    : (float) $item->unit_price;

                $discountPercent =
                    array_key_exists(
                        'discount_percent',
                        $data
                    )
                    ? (float) $data['discount_percent']
                    : (float) $item->discount_percent;

                $discountAmount =
                    array_key_exists(
                        'discount_amount',
                        $data
                    )
                    ? (float) $data['discount_amount']
                    : (float) $item->discount_amount;

                $discountSource =
                    array_key_exists(
                        'discount_source',
                        $data
                    )
                    ? (string) $data['discount_source']
                    : 'percent';

                if (
                    ! in_array(
                        $discountSource,
                        ['percent', 'amount'],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid discount calculation source.'
                    );
                }

                $taxPercent =
                    array_key_exists(
                        'tax_percent',
                        $data
                    )
                    ? (float) $data['tax_percent']
                    : (float) $item->tax_percent;

                /*
                |--------------------------------------------------------------------------
                | VALIDATION
                |--------------------------------------------------------------------------
                */

                if ($assignedQty < 0) {
                    throw new RuntimeException(
                        'Assigned quantity cannot be negative.'
                    );
                }

                if ($assignedQty > (float) $item->requested_qty) {
                    throw new RuntimeException(
                        'Assigned quantity cannot exceed requested quantity.'
                    );
                }

                if ($unitPrice < 0) {
                    throw new RuntimeException(
                        'Unit price cannot be negative.'
                    );
                }

                if (
                    $discountPercent < 0
                    || $discountPercent > 100
                ) {
                    throw new RuntimeException(
                        'Discount percent must be between 0 and 100.'
                    );
                }

                if (
                    ! in_array(
                        $discountSource,
                        ['percent', 'amount'],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid discount calculation source.'
                    );
                }


                if (
                    $taxPercent < 0
                    || $taxPercent > 100
                ) {
                    throw new RuntimeException(
                        'Tax percent must be between 0 and 100.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | PRICING CALCULATION
                |--------------------------------------------------------------------------
                */

                $grossAmount = round(
                    $assignedQty * $unitPrice,
                    2
                );

                if ($discountSource === 'amount') {

                    $discountAmount = round(
                        max(
                            0,
                            min(
                                $grossAmount,
                                $discountAmount
                            )
                        ),
                        2
                    );

                    $discountPercent =
                        $grossAmount > 0
                            ? round(
                                ($discountAmount / $grossAmount) * 100,
                                2
                            )
                            : 0;

                } else {

                    $discountPercent = max(
                        0,
                        min(
                            100,
                            $discountPercent
                        )
                    );

                    $discountAmount = round(
                        $grossAmount
                        * ($discountPercent / 100),
                        2
                    );
                }

                $netAmount = round(
                    max(0, $grossAmount - $discountAmount),
                    2
                );

                $taxAmount = round(
                    $netAmount
                    * ($taxPercent / 100),
                    2
                );

                $lineTotal = round(
                    $netAmount
                    + $taxAmount,
                    2
                );

                /*
                |--------------------------------------------------------------------------
                | UPDATE ITEM
                |--------------------------------------------------------------------------
                */

                $payload = [

                    'assigned_qty' =>
                        $assignedQty,

                    'unit_price' =>
                        $unitPrice,

                    'discount_percent' =>
                        $discountPercent,

                    'discount_amount' =>
                        $discountAmount,

                    'tax_percent' =>
                        $taxPercent,

                    'tax_amount' =>
                        $taxAmount,

                    'gross_amount' =>
                        $grossAmount,

                    'net_amount' =>
                        $netAmount,

                    'line_total' =>
                        $lineTotal,

                    'grand_total' =>
                        $lineTotal,

                    'updated_by' =>
                        $userId,
                ];

                $item->update($payload);


                /*
                |--------------------------------------------------------------------------
                | MARK ADM AS UPDATED
                |--------------------------------------------------------------------------
                |
                | A successful Assignment Item update means that the
                | Assignment Direct Market has been updated.
                |
                | Draft → Updated
                |
                | Pricing completeness is NOT used as the status gate.
                | Submit remains the business gate before approval.
                |
                |--------------------------------------------------------------------------
                */

                $assignment->refresh();

                if (
                    $assignment->status ===
                    AssignmentDirectMarket::STATUS_DRAFT
                ) {
                    $assignment->update([
                        'status' =>
                            AssignmentDirectMarket::STATUS_UPDATED,

                        'updated_by' =>
                            $userId,
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | OPTIONAL NON-PRICING FIELDS
                |--------------------------------------------------------------------------
                */

                $allowed = [

                    'supplier_id',
                    'quotation_number',
                    'quotation_date',
                    'lead_time_days',
                    'delivery_date',
                    'tax_id',
                    'tax_name',
                    'buyer_notes',
                    'remarks',
                ];

                foreach ($allowed as $field) {

                    if (
                        array_key_exists(
                            $field,
                            $data
                        )
                    ) {
                        $item->update([
                            $field =>
                                $data[$field],
                        ]);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | REFRESH ADM TOTALS
                |--------------------------------------------------------------------------
                */

                $this->refreshTotals(
                    $assignment
                );

                return $item->fresh([
                    'assignmentDirectMarket',
                    'directMarketItem',
                    'supplier',
                ]);
            }
        );
    }

    /**
     * Refresh Assignment Direct Market totals.
     */
    protected function refreshTotals(
        AssignmentDirectMarket $assignment,
    ): void {

        $items = $assignment->items()
            ->lockForUpdate()
            ->get();

        /*
        |--------------------------------------------------------------------------
        | ADM Header Has No Pricing Columns
        |--------------------------------------------------------------------------
        |
        | Pricing is stored at Assignment Direct Market Item level.
        |
        | Therefore this method does not update the ADM header.
        |
        | Ensure each item has a synchronized grand_total.
        |--------------------------------------------------------------------------
        */

        foreach ($items as $item) {

            $grandTotal = round(
                (float) $item->line_total,
                2
            );

            if (
                (float) $item->grand_total
                !== $grandTotal
            ) {

                $item->update([
                    'grand_total' =>
                        $grandTotal,
                ]);
            }
        }
    }

}