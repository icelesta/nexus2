<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use RuntimeException;

use App\Services\Approval\ApprovalTransactionService;

use App\Models\AssignmentMaterialRequisition;
use App\Models\AssignmentMaterialRequisitionItem;
use App\Models\PurchaseRequisition;
use App\Models\TransactionNumbering;
use App\Models\PurchaseRequisitionItem;
use App\Models\ApprovalTransaction;
use App\Models\ApprovalTransactionStep;

use App\Services\Numbering\NumberingService;

use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Gate;


class AssignmentMaterialRequisitionService
{
    /**
     * Constructor.
     */
    public function __construct(
        protected AssignmentMaterialRequisition $model,
        protected AssignmentMaterialRequisitionItemService $itemService,
        protected PricingService $pricingService,
        protected NumberingService $numberingService,
        protected ApprovalTransactionService $approvalTransactionService,
        protected DatabaseManager $db,
    ) {
    }

    public function create(array $data): AssignmentMaterialRequisition
    {
        $this->validateCreate($data);

        return $this->db->transaction(function () use ($data) {

            /*
            |--------------------------------------------------------------------------
            | Prepare Material Requisition
            |--------------------------------------------------------------------------
            */

            $purchaseRequisition = $this->preparePurchaseRequisition(
                $data
            );

            /*
            |--------------------------------------------------------------------------
            | Create Assignment Header
            |--------------------------------------------------------------------------
            */

            $assignment = $this->createAssignmentHeader(
                $purchaseRequisition,
                $data,
            );


            /*
            |--------------------------------------------------------------------------
            | Header Snapshot
            |--------------------------------------------------------------------------
            |
            | Implemented in Sprint 5.8.1.3
            |
            */

            $this->copyHeaderSnapshot(
                $assignment,
                $purchaseRequisition,
            );

            /*
            |--------------------------------------------------------------------------
            | Item Snapshot
            |--------------------------------------------------------------------------
            |
            | Implemented in Sprint 5.8.1.4
            |
            */

            $this->copyPurchaseRequisitionItems(
                $assignment,
                $purchaseRequisition,
            );

            /*
            |--------------------------------------------------------------------------
            | Refresh Summary
            |--------------------------------------------------------------------------
            |
            | Implemented in Sprint 5.8.1.5
            |
            */

            // $this->refreshHeaderSummary(
            //     $assignment,
            // );

            /*
            |--------------------------------------------------------------------------
            | Return
            |--------------------------------------------------------------------------
            */

            return $assignment->refresh();

        });
    }


    /**
     * Create Assignment Material Requisition
     * from an approved Material Requisition.
     *
     * AM-5.5.2
     *
     * This method is the official integration point
     * between Material Requisition Approval and AMR.
     */
    public function createFromApprovedPurchaseRequisition(
        int $purchaseRequisitionId,
    ): AssignmentMaterialRequisition {

        $purchaseRequisition = PurchaseRequisition::query()
            ->with([
                'items',
                'company',
                'businessUnit',
                'branch',
                'department',
                'section',
                'costCenter',
                'warehouse',
            ])
            ->findOrFail($purchaseRequisitionId);

        /*
        |--------------------------------------------------------------------------
        | Approval Gate
        |--------------------------------------------------------------------------
        */

        $this->validatePurchaseRequisition(
            $purchaseRequisition
        );

        /*
        |--------------------------------------------------------------------------
        | Create AMR
        |--------------------------------------------------------------------------
        |
        | Reuse existing create() pipeline so there is
        | only ONE snapshot implementation.
        |
        */

        return $this->create([
            'purchase_requisition_id' => $purchaseRequisition->id,

            'currency_id' => $purchaseRequisition->currency_id,

            'exchange_rate' =>
                $purchaseRequisition->exchange_rate ?? 1.000000,

            'assigned_to' => null,

            'assigned_by' => auth()->id(),

            'remarks' =>
                'Automatically generated from approved Material Requisition '
                . $purchaseRequisition->pr_no,
        ]);
    }
    

    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    /**
     * Update Assignment Material Requisition.
     */
    public function update(
        int $id,
        array $data,
    ): AssignmentMaterialRequisition {

        $this->validateUpdate($data);

        return $this->db->transaction(function () use (
            $id,
            $data,
        ) {

            $assignment = $this->findById($id);

            if (! $this->canModify($assignment)) {

                throw new \RuntimeException(
                    'Assignment Material Requisition cannot be modified.'
                );
            }

            $data['updated_by'] = auth()->id();

            $assignment->update($data);

            return $assignment->refresh();


        });
    }

    /*
    |--------------------------------------------------------------------------
    | Delete
    |--------------------------------------------------------------------------
    */

    /**
     * Delete Assignment Material Requisition.
     */
    public function delete(
        int $id,
    ): bool {

        return $this->db->transaction(function () use ($id) {

            $assignment = $this->findById($id);

            if (! $assignment->canDelete()) {
                throw new RuntimeException(
                    'Only Draft or Assigned Assignment Material Requisition can be deleted.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Audit Trail
            |--------------------------------------------------------------------------
            */

            $assignment->update([
                'deleted_by' => auth()->id(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Soft Delete
            |--------------------------------------------------------------------------
            */

            return (bool) $assignment->delete();

        });
    }

    /*
    |--------------------------------------------------------------------------
    | Workflow
    |--------------------------------------------------------------------------
    */

    /**
     * Submit Assignment Material Requisition.
     *
     * AMR Workflow:
     *
     * Draft
     *   ↓
     * Updated
     *   ↓
     * Submit
     *   ↓
     * Waiting Approval
     *
     * AMR stops here.
     *
     * AMR does NOT perform:
     * - Approval
     * - Rejection
     * - Completion
     *
     * After AMR submission, the next approval level
     * of the original Material Requisition Approval
     * Transaction is activated.
     */
    public function submit(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($id) {

            /*
            |--------------------------------------------------------------------------
            | Load AMR
            |--------------------------------------------------------------------------
            */

            $assignment = $this->findById($id);

            /*
            |--------------------------------------------------------------------------
            | Validate Submit Requirements
            |--------------------------------------------------------------------------
            |
            | Submit is a business workflow transition. It must not be possible
            | to bypass the AMR completion rules through a custom Filament action.
            |
            */

            $this->validateDocument($assignment);

            /*
            |--------------------------------------------------------------------------
            | Validate Workflow
            |--------------------------------------------------------------------------
            |
            | Only UPDATED AMR may be submitted.
            |
            */

            $this->validateWorkflowTransition(
                $assignment,
                AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL,
            );

            /*
            |--------------------------------------------------------------------------
            | Move AMR to Waiting Approval
            |--------------------------------------------------------------------------
            */

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL,

                'updated_by' => auth()->id(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Activate Next MR Approval Level
            |--------------------------------------------------------------------------
            |
            | AMR does NOT approve anything.
            |
            | The approval transaction remains attached
            | to the original Material Requisition.
            |
            | Example:
            |
            | MR Approval Level 1
            |        ↓
            |      APPROVED
            |        ↓
            |      AMR Buyer
            |        ↓
            |    Submit AMR
            |        ↓
            | MR Approval Level 2
            |        ↓
            |      PENDING
            |
            */

            $this->approvalTransactionService
                ->activateNextMaterialRequisitionLevel(
                    (int) $assignment->purchase_requisition_id
                );

            /*
            |--------------------------------------------------------------------------
            | Return Fresh AMR
            |--------------------------------------------------------------------------
            */

            return $assignment->refresh();
        });
    }

    /**
     * Request Approval Assignment Material Requisition.
     */
    public function requestApproval(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($id) {

            $assignment = $this->findById($id);

            $this->validateWorkflowTransition(
                $assignment,
                AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL,
            );

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL,
            ]);

            return $assignment->refresh();

        });
    }


    /**
     * Approve Assignment Material Requisition.
     */
    public function approve(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($id) {

            $assignment = $this->findById($id);

            $this->validateWorkflowTransition(
                $assignment,
                AssignmentMaterialRequisition::STATUS_APPROVED,
            );            

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_APPROVED,
            ]);

            return $assignment->refresh();


        });
    }

    /**
     * Reject Assignment Material Requisition.
     */
    public function reject(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($id) {

            $assignment = $this->findById($id);

            $this->validateWorkflowTransition(
                $assignment,
                AssignmentMaterialRequisition::STATUS_REJECTED,
            );          

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_REJECTED,
            ]);

            return $assignment->refresh();


        });
    }

    /**
     * Complete Assignment Material Requisition.
     */
    public function complete(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($id) {

            $assignment = $this->findById($id);

            $this->validateWorkflowTransition(
                $assignment,
                AssignmentMaterialRequisition::STATUS_COMPLETED,
            );           

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_COMPLETED,
            ]);

            return $assignment->refresh();


        });
    }

    /**
     * Cancel Assignment Material Requisition.
     */
    public function cancel(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($id) {

            $assignment = $this->findById($id);

            $this->validateWorkflowTransition(
                $assignment,
                AssignmentMaterialRequisition::STATUS_CANCELLED,
            );            

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_CANCELLED,
            ]);

            return $assignment->refresh();


        });
    }


    /*
    |--------------------------------------------------------------------------
    | Buyer Assignment
    |--------------------------------------------------------------------------
    */

    /**
     * Assign Buyer.
     */
    public function assignBuyer(
        int $id,
        int $userId,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use (
            $id,
            $userId,
        ) {

            $assignment = $this->findById($id);

            if (! $assignment->canEdit()) {
                throw new RuntimeException(
                    'Assignment Material Requisition cannot be modified.'
                );
            }            

            $this->validateBuyerAssignment(
                $userId
            );

            $assignment->update([

                'assigned_to' => $userId,

                'assigned_by' => auth()->id(),

                'assigned_at' => now(),

            ]);

            return $assignment->refresh();


        });
    }

    /**
     * Reassign Buyer.
     */
    public function reassignBuyer(
        int $id,
        int $userId,
    ): AssignmentMaterialRequisition {

        return $this->assignBuyer(
            $id,
            $userId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Requisition Reference
    |--------------------------------------------------------------------------
    */

    /**
     * Find Purchase Requisition.
     *
     * @throws ModelNotFoundException
     */
    protected function findPurchaseRequisition(
        int $id,
    ): PurchaseRequisition {
        return PurchaseRequisition::query()
            ->findOrFail($id);
    }

    /**
     * Validate Purchase Requisition before Assignment creation.
     *
     * Ensures that the selected Material Requisition
     * is eligible to become an Assignment Material Requisition.
     *
     * Validation Rules:
     * - Document must not be soft deleted.
     * - Status must be Submitted or Approved.
     * - Assignment must not already exist.
     *
     * @throws RuntimeException
     */
    protected function validatePurchaseRequisition(
        PurchaseRequisition $purchaseRequisition,
    ): void {

        /*
        |--------------------------------------------------------------------------
        | Soft Delete Validation
        |--------------------------------------------------------------------------
        */

        if ($purchaseRequisition->deleted_at !== null) {
            throw new RuntimeException(
                'Material Requisition has been deleted.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Status Validation
        |--------------------------------------------------------------------------
        */

        if (! $purchaseRequisition->exists) {

            throw new RuntimeException(
                'Material Requisition not found.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Approval Gate
        |--------------------------------------------------------------------------
        |
        | Assignment Material Requisition may ONLY be created
        | after the Material Requisition has completed approval.
        |
        */

        if (
            $purchaseRequisition->status
            !== PurchaseRequisition::STATUS_APPROVED
        ) {

            throw new RuntimeException(
                "Material Requisition [{$purchaseRequisition->pr_no}] "
                . "is not approved yet. "
                . "Current status: [{$purchaseRequisition->status}]."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Item Validation
        |--------------------------------------------------------------------------
        */

        if (! $purchaseRequisition->items()->exists()) {

            throw new RuntimeException(
                'Material Requisition has no items.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Duplicate Assignment Validation
        |--------------------------------------------------------------------------
        */

        $alreadyAssigned = AssignmentMaterialRequisition::query()
            ->where(
                'purchase_requisition_id',
                $purchaseRequisition->id,
            )
            ->exists();

        if ($alreadyAssigned) {
            throw new RuntimeException(
                'Material Requisition has already been assigned.'
            );
        }
    }


    /**
     * Prepare Purchase Requisition.
     *
     * Load and validate the selected
     * Material Requisition before Assignment creation.
     */
    protected function preparePurchaseRequisition(
        array $data,
    ): PurchaseRequisition {

    $purchaseRequisition = PurchaseRequisition::query()
        ->with([
            'items',
            'company',
            'businessUnit',
            'branch',
            'department',
            'section',
            'costCenter',
            'warehouse',
        ])
        ->findOrFail(
            $data['purchase_requisition_id']
        );

        $this->validatePurchaseRequisition(
            $purchaseRequisition
        );

        return $purchaseRequisition;
    }



    /**
     * Create Assignment Material Requisition header.
     */
    protected function createAssignmentHeader(
        PurchaseRequisition $purchaseRequisition,
        array $data,
    ): AssignmentMaterialRequisition {

    $documentNumber = $this->numberingService->generate(
        documentType: TransactionNumbering::DOC_ASSIGNMENT_MATERIAL,
        companyId: $purchaseRequisition->company_id,
        businessUnitId: $purchaseRequisition->business_unit_id,
        branchId: $purchaseRequisition->branch_id,
        departmentId: $purchaseRequisition->department_id,
    );

    return $this->model->create([

        /*
        |--------------------------------------------------------------------------
        | Document Information
        |--------------------------------------------------------------------------
        */

        'document_no'   => $documentNumber,
        'document_date' => today(),

        /*
        |--------------------------------------------------------------------------
        | Purchase Requisition Reference
        |--------------------------------------------------------------------------
        */

        'purchase_requisition_id' => $purchaseRequisition->id,

        /*
        |--------------------------------------------------------------------------
        | Assignment Information
        |--------------------------------------------------------------------------
        */

        'assigned_to' => $data['assigned_to'] ?? null,
        'assigned_by' => $data['assigned_by'] ?? auth()->id(),
        'assigned_at' => $data['assigned_at'] ?? now(),

        /*
        |--------------------------------------------------------------------------
        | Financial
        |--------------------------------------------------------------------------
        */

        'currency_id'   => $data['currency_id'] ?? null,

        'exchange_rate' => $data['exchange_rate'] ?? 1.000000,

        'remarks' => $data['remarks'] ?? null,

        /*
        |--------------------------------------------------------------------------
        | Workflow
        |--------------------------------------------------------------------------
        */

        'status' => AssignmentMaterialRequisition::STATUS_DRAFT,

        /*
        |--------------------------------------------------------------------------
        | Audit Trail
        |--------------------------------------------------------------------------
        */

        'created_by' => auth()->id(),

    ]);

    }


    /*
    |--------------------------------------------------------------------------
    | Purchase Requisition Synchronization
    |--------------------------------------------------------------------------
    */

    /**
     * Synchronize Assignment Items with the selected
     * Material Requisition.
     *
     * Workflow:
     * - Validate Assignment status.
     * - Load Material Requisition.
     * - Clear existing Assignment Items.
     * - Copy Material Requisition Items.
     * - Refresh Assignment summary.
     *
     * @throws RuntimeException
     */
    public function syncPurchaseRequisitionItems(
        AssignmentMaterialRequisition $assignment,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use ($assignment) {

            /*
            |--------------------------------------------------------------------------
            | Validate Assignment
            |--------------------------------------------------------------------------
            */

            if (! $assignment->canEdit()) {
                throw new RuntimeException(
                    'Assignment Material Requisition cannot be modified.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Load Material Requisition
            |--------------------------------------------------------------------------
            */

            $purchaseRequisition = $assignment
                ->purchaseRequisition()
                ->with('items')
                ->first();

            if (! $purchaseRequisition) {
                throw new RuntimeException(
                    'Material Requisition not found.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Synchronize Items
            |--------------------------------------------------------------------------
            */

            $this->clearAssignmentItems($assignment);

            $this->copyPurchaseRequisitionItems(
                $assignment,
                $purchaseRequisition,
            );

            /*
            |--------------------------------------------------------------------------
            | Refresh Summary
            |--------------------------------------------------------------------------
            */

            $this->refreshItems(
                $assignment->id,
            );

            return $assignment->refresh();

        });
    }


    /**
     * Remove all Assignment Items before synchronization.
     *
     * Existing Assignment Items are deleted so the latest
     * Material Requisition Items can be copied without
     * creating duplicates.
     */
    protected function clearAssignmentItems(
        AssignmentMaterialRequisition $assignment,
    ): void {

        /*
        |--------------------------------------------------------------------------
        | Delete Existing Assignment Items
        |--------------------------------------------------------------------------
        */

        $assignment
            ->items()
            ->delete();
    }


    /**
     * Copy Material Requisition Items into Assignment Items.
     *
     * Creates a transactional snapshot of every Material
     * Requisition Item so future changes on the original
     * document will not affect this Assignment.
     */
    protected function copyPurchaseRequisitionItems(
        AssignmentMaterialRequisition $assignment,
        PurchaseRequisition $purchaseRequisition,
    ): void {

        /*
        |--------------------------------------------------------------------------
        | Load Relationships
        |--------------------------------------------------------------------------
        */

        $purchaseRequisition->loadMissing([
            'items.item',
            'items.uom',
            'items.warehouse',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Copy Snapshot
        |--------------------------------------------------------------------------
        */

        foreach ($purchaseRequisition->items as $purchaseRequisitionItem) {

            $item = $purchaseRequisitionItem->item;
            $uom = $purchaseRequisitionItem->uom;
            $warehouse = $purchaseRequisitionItem->warehouse;

            $assignment->items()->create([

                /*
                |--------------------------------------------------------------------------
                | Source Reference
                |--------------------------------------------------------------------------
                */

                'purchase_requisition_item_id' => $purchaseRequisitionItem->id,

                /*
                |--------------------------------------------------------------------------
                | Item Snapshot
                |--------------------------------------------------------------------------
                */

                'item_id'              => $purchaseRequisitionItem->item_id,
                'item_code'            => $item?->item_code,
                'item_name'            => $item?->item_name,
                'item_description'     => $item?->description,
                'specification'        => $item?->remarks,

                /*
                |--------------------------------------------------------------------------
                | UOM Snapshot
                |--------------------------------------------------------------------------
                */

                'uom_id'               => $purchaseRequisitionItem->uom_id,
                'uom_code'             => $uom?->uom_code,
                'uom_name'             => $uom?->uom_name,

                /*
                |--------------------------------------------------------------------------
                | Quantity Snapshot
                |--------------------------------------------------------------------------
                */

                'requested_qty'        => $purchaseRequisitionItem->quantity,
                'approved_qty'         => $purchaseRequisitionItem->quantity,
                'remaining_qty'        => $purchaseRequisitionItem->quantity,

                /*
                |--------------------------------------------------------------------------
                | Warehouse Snapshot
                |--------------------------------------------------------------------------
                */

                'warehouse_id'         => $purchaseRequisitionItem->warehouse_id,
                'warehouse_code'       => $warehouse?->warehouse_code,
                'warehouse_name'       => $warehouse?->warehouse_name,

                /*
                |--------------------------------------------------------------------------
                | Requirement
                |--------------------------------------------------------------------------
                */

                'required_date'        => $purchaseRequisitionItem->required_date,
                'delivery_location'    => $purchaseRequisition->delivery_location,

                /*
                |--------------------------------------------------------------------------
                | Buyer Assignment Default
                |--------------------------------------------------------------------------
                */

                'assigned_qty'         => $purchaseRequisitionItem->quantity,

                'supplier_id'          => null,

                'unit_price' => 0.00,

                'quotation_number'     => null,
                'quotation_date'       => null,

                'lead_time_days'       => null,
                'delivery_date'        => null,

                'discount_percent'     => 0,
                'discount_amount'      => 0,

                'tax_percent'          => 0,
                'tax_amount'           => 0,

                'line_total'           => 0,

                'buyer_notes'          => null,

                'is_selected_supplier' => false,

                /*
                |--------------------------------------------------------------------------
                | Workflow
                |--------------------------------------------------------------------------
                */

                'status' => AssignmentMaterialRequisitionItem::STATUS_DRAFT,

                'approval_status' =>
                    AssignmentMaterialRequisitionItem::APPROVAL_PENDING,

                /*
                |--------------------------------------------------------------------------
                | Remarks
                |--------------------------------------------------------------------------
                */

                'remarks' => $purchaseRequisitionItem->remarks,

            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    /**
     * Validate Create Request.
     *
     * @throws ValidationException
     */
    protected function validateCreate(array $data): void
    {
        Validator::make($data, [

            'purchase_requisition_id' => [
                'required',
                'integer',
                'exists:purchase_requisitions,id',
            ],

            'assigned_to' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'assigned_by' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'remarks' => [
                'nullable',
                'string',
            ],

            'currency_id' => [
                'required',
                'integer',
                'exists:currencies,id',
            ],

            'exchange_rate' => [
                'required',
                'numeric',
                'gt:0',
            ],


        ])->validate();
    }

    /**
     * Validate Update Request.
     *
     * @throws ValidationException
     */
    protected function validateUpdate(array $data): void
    {
        Validator::make($data, [

            'assigned_to' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'assigned_by' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'remarks' => [
                'sometimes',
                'nullable',
                'string',
            ],


            'currency_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:currencies,id',
            ],

            'exchange_rate' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
            ],            

        ])->validate();
    }

    /**
     * Validate Buyer Assignment.
     *
     * @throws ValidationException
     */
    protected function validateBuyerAssignment(
        int $userId,
    ): void {

        Validator::make(

            [
                'assigned_to' => $userId,
            ],

            [
                'assigned_to' => [
                    'required',
                    'integer',
                    'exists:users,id',
                ],
            ]

        )->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    /**
     * Find Assignment Material Requisition.
     *
     * @throws ModelNotFoundException
     */
    protected function findById(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->model
            ->newQuery()
            ->findOrFail($id);
    }

    /**
     * Determine whether the Assignment Material Requisition
     * can be modified based on the current business rules.
     *
     * Business rules are delegated to the model in order to keep
     * the service independent from document status logic.
     */
    protected function canModify(
        AssignmentMaterialRequisition $assignment,
    ): bool {
        return $assignment->canEdit();
    }





    /*
    |--------------------------------------------------------------------------
    | Item Integration
    |--------------------------------------------------------------------------
    */

    /**
     * Refresh Header.
     */
    public function refreshHeader(
        int $id,
    ): AssignmentMaterialRequisition {

        return $this->findById($id)
            ->refresh();
    }

    /**
     * Determine whether document has items.
     */
    public function hasItems(
        int $id,
    ): bool {

        $assignment = $this->findById($id);

        return $assignment
            ->items()
            ->exists();
    }

    /**
     * Count assignment items.
     */
    public function itemCount(
        int $id,
    ): int {

        return $this
            ->findById($id)
            ->items()
            ->count();
    }

    /**
     * Refresh Item Summary.
     */

    // Implemented in AssignmentMaterialRequisitionItemService
    public function refreshItems(
        int $id,
    ): AssignmentMaterialRequisition {

        $assignment = $this->findById($id);

        $this->itemService
            ->refreshHeader($assignment);

        return $assignment
            ->refresh();
    }


    public function assignSupplier(
        int $itemId,
        ?int $supplierId,
    ): AssignmentMaterialRequisitionItem {

        return $this->db->transaction(function () use (
            $itemId,
            $supplierId,
        ) {

            $item = AssignmentMaterialRequisitionItem::query()
                ->findOrFail($itemId);

            if (! $item->canEdit()) {
                throw new RuntimeException(
                    'Item cannot be modified.'
                );
            }

            $item->update([
                'supplier_id' => $supplierId,
            ]);

            return $item->refresh();

        });

    }

    /**
     * Update Assignment Item.
     *
     * Buyer can update:
     * - Supplier
     * - Assigned Qty
     * - Unit Price
     * - Discount %
     * - Discount Amount
     */
    public function updateAssignmentItem(
        int $itemId,
        ?int $supplierId,
        float $assignedQty,
        float $unitPrice,
        float $discountPercent = 0,
        float $discountAmount = 0,
        ?int $taxId = null,
    ): AssignmentMaterialRequisitionItem {

        return $this->db->transaction(function () 

        use (
            $itemId,
            $supplierId,
            $assignedQty,
            $unitPrice,
            $discountPercent,
            $discountAmount,
            $taxId,
        ) {

            $item = AssignmentMaterialRequisitionItem::query()
                ->findOrFail($itemId);

            $tax = null;

            if ($taxId) {

                $tax = \App\Models\TaxMaster::query()
                    ->find($taxId);

            }

            if (! $item->canEdit()) {
                throw new RuntimeException(
                    'Item cannot be modified.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Gross Amount
            |--------------------------------------------------------------------------
            */

            $grossAmount = round(
                $assignedQty * $unitPrice,
                2
            );

            /*
            |--------------------------------------------------------------------------
            | Discount
            |--------------------------------------------------------------------------
            */

            if ($discountPercent > 0) {

                $discountAmount = round(
                    $grossAmount * ($discountPercent / 100),
                    2,
                );

            } elseif ($discountAmount > 0 && $grossAmount > 0) {

                $discountPercent = round(
                    ($discountAmount / $grossAmount) * 100,
                    2,
                );

            }

            /*
            |--------------------------------------------------------------------------
            | Sub Total (Hidden)
            |--------------------------------------------------------------------------
            */

            $subTotal = max(
                0,
                $grossAmount - $discountAmount,
            );

            /*
            |--------------------------------------------------------------------------
            | Tax
            |--------------------------------------------------------------------------
            */

            $taxPercent = (float) ($tax?->tax_rate ?? 0);

            $taxAmount = round(
                $subTotal * ($taxPercent / 100),
                2,
            );

            /*
            |--------------------------------------------------------------------------
            | Grand Total
            |--------------------------------------------------------------------------
            */

            $grandTotal = $subTotal;

            if ($tax) {

                if ($tax->is_withholding) {

                    $grandTotal -= $taxAmount;

                } else {

                    $grandTotal += $taxAmount;

                }
            }

            $grandTotal = round($grandTotal, 2);



            /*
            |--------------------------------------------------------------------------
            | Update
            |--------------------------------------------------------------------------
            */

            $item->update([

                'supplier_id'       => $supplierId,
                'assigned_qty'      => $assignedQty,
                'unit_price'        => $unitPrice,
                'discount_percent'  => $discountPercent,
                'discount_amount'   => $discountAmount,
                'tax_id'            => $tax?->id,
                'tax_name'          => $tax?->tax_name,
                'tax_percent'       => $taxPercent,
                'tax_amount'        => $taxAmount,
                'line_total'        => $subTotal,
                'grand_total'       => $grandTotal,

            ]);

            /*
            |--------------------------------------------------------------------------
            | AMR Header Status
            |--------------------------------------------------------------------------
            */

            $assignment = $item->assignmentMaterialRequisition;

            if (
                $assignment
                && $assignment->status === AssignmentMaterialRequisition::STATUS_DRAFT
            ) {
                $assignment->update([
                    'status' => AssignmentMaterialRequisition::STATUS_UPDATED,
                ]);
            }

            return $item->refresh();

        });
    }


    /**
     * Validate AMR before Submit.
     *
     * This is the authoritative business gate for the Submit action.
     * Form-level required rules are intentionally not sufficient because
     * the Submit action is a custom action and can bypass normal form save
     * validation.
     *
     * Requirements:
     * - AMR must still be editable.
     * - Shipping Address must be saved.
     * - Payment Instruction must be saved and non-empty.
     * - At least one Assignment Item must exist.
     * - EVERY Assignment Item must have:
     *   - Supplier
     *   - Assigned Qty > 0
     *   - Unit Price > 0
     *
     * @throws RuntimeException
     */
    protected function validateDocument(
        AssignmentMaterialRequisition $assignment,
    ): void {

        if (! $this->canModify($assignment)) {
            throw new RuntimeException(
                'Assignment Material Requisition cannot be modified.'
            );
        }

        $errors = [];

        /*
        |--------------------------------------------------------------------------
        | Header Validation
        |--------------------------------------------------------------------------
        */

        if (blank($assignment->shipping_address_id)) {
            $errors[] = 'Shipping Address is required.';
        }

        if (blank($assignment->payment_instruction)) {
            $errors[] = 'Payment Instruction is required.';
        }

        /*
        |--------------------------------------------------------------------------
        | Assignment Items Validation
        |--------------------------------------------------------------------------
        */

        $items = $assignment
            ->items()
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {

            $errors[] = 'Assignment Items are required.';

        } else {

            foreach ($items as $index => $item) {

                $itemNumber = $index + 1;

                $itemCode = trim((string) ($item->item_code ?? ''));
                $itemName = trim((string) ($item->item_name ?? ''));

                $itemLabel = match (true) {
                    $itemCode !== '' && $itemName !== ''
                        => "Item #{$itemNumber} ({$itemCode} - {$itemName})",
                    $itemCode !== ''
                        => "Item #{$itemNumber} ({$itemCode})",
                    $itemName !== ''
                        => "Item #{$itemNumber} ({$itemName})",
                    default
                        => "Item #{$itemNumber}",
                };

                if (blank($item->supplier_id)) {
                    $errors[] = "{$itemLabel}: Supplier is not assigned.";
                }

                if ((float) $item->assigned_qty <= 0) {
                    $errors[] = "{$itemLabel}: Assigned Qty must be greater than zero.";
                }

                if ((float) $item->unit_price <= 0) {
                    $errors[] = "{$itemLabel}: Unit Price must be greater than zero.";
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Block Submit
        |--------------------------------------------------------------------------
        */

        if ($errors !== []) {

            throw new RuntimeException(
                "Unable to submit Assignment Material Requisition:\n\n"
                . implode(
                    "\n",
                    array_map(
                        static fn (string $error): string => '• ' . $error,
                        $errors,
                    ),
                )
            );
        }
    }

    /**
     * Validate workflow transition.
     */
    protected function validateWorkflowTransition(
        AssignmentMaterialRequisition $assignment,
        string $targetStatus,
    ): void {

        $allowed = $this->getAllowedTransitions();

        $current = $assignment->status;

        if (! in_array(
            $targetStatus,
            $allowed[$current] ?? [],
            true,
        )) {

            throw new RuntimeException(
                "Workflow transition from [{$current}] to [{$targetStatus}] is not allowed."
            );
        }
    }

    /**
     * Allowed AMR workflow transitions.
     *
     * AMR workflow ends at Waiting Approval.
     *
     * Approval is NOT performed on AMR.
     */
    protected function getAllowedTransitions(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Draft
            |--------------------------------------------------------------------------
            */

            AssignmentMaterialRequisition::STATUS_DRAFT => [
                AssignmentMaterialRequisition::STATUS_UPDATED,
                AssignmentMaterialRequisition::STATUS_CANCELLED,
            ],

            /*
            |--------------------------------------------------------------------------
            | Updated
            |--------------------------------------------------------------------------
            */

            AssignmentMaterialRequisition::STATUS_UPDATED => [
                AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL,
                AssignmentMaterialRequisition::STATUS_CANCELLED,
            ],

            /*
            |--------------------------------------------------------------------------
            | Assigned
            |--------------------------------------------------------------------------
            |
            | Kept for backward compatibility with existing AMR records.
            |
            */

            AssignmentMaterialRequisition::STATUS_ASSIGNED => [
                AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL,
                AssignmentMaterialRequisition::STATUS_CANCELLED,
            ],

            /*
            |--------------------------------------------------------------------------
            | Waiting Approval
            |--------------------------------------------------------------------------
            |
            | FINAL AMR STATE.
            |
            | AMR does not transition to:
            | - Approved
            | - Rejected
            | - Completed
            |
            | Further approval belongs to the original
            | Material Requisition approval transaction.
            |
            */

            AssignmentMaterialRequisition::STATUS_WAITING_APPROVAL => [
                AssignmentMaterialRequisition::STATUS_APPROVED,
                AssignmentMaterialRequisition::STATUS_REJECTED,
            ],

            /*
            |--------------------------------------------------------------------------
            | Legacy States
            |--------------------------------------------------------------------------
            |
            | These constants remain for backward compatibility
            | with historical AMR records.
            |
            | They are no longer part of the active AMR workflow.
            |
            */

            AssignmentMaterialRequisition::STATUS_APPROVED => [],

            AssignmentMaterialRequisition::STATUS_COMPLETED => [],

            AssignmentMaterialRequisition::STATUS_REJECTED => [],

            AssignmentMaterialRequisition::STATUS_CANCELLED => [],
        ];
    }

    /**
     * Split the requested quantity of one AMR item into a new row
     * within the same Assignment Material Requisition.
     *
     * Requested, approved and remaining quantities are partitioned.
     * Assigned quantity follows Option B.
     */
    public function splitQuantity(
        int $assignmentId,
        int $itemId,
        float $quantityToSplit,
    ): AssignmentMaterialRequisitionItem {

        return $this->db->transaction(function () use (
            $assignmentId,
            $itemId,
            $quantityToSplit,
        ): AssignmentMaterialRequisitionItem {

            // Lock AMR header.
            $assignment = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            Gate::authorize('update', $assignment);

            $actorId = auth()->id();

            if ($actorId === null) {
                throw new RuntimeException(
                    'Authenticated user is required to split AMR quantity.'
                );
            }

            if (! in_array(
                $assignment->status,
                [
                    AssignmentMaterialRequisition::STATUS_DRAFT,
                    AssignmentMaterialRequisition::STATUS_UPDATED,
                ],
                true
            )) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Split QTY is only available when AMR is Draft or Updated.',
                ]);
            }

            // Lock selected AMR item.
            $item = AssignmentMaterialRequisitionItem::query()
                ->where('assignment_material_requisition_id', $assignment->id)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $requestedQty = round((float) $item->requested_qty, 4);
            $approvedQty = round((float) $item->approved_qty, 4);
            $remainingQty = round((float) $item->remaining_qty, 4);
            $assignedQty = round((float) $item->assigned_qty, 4);

            if (! is_finite($quantityToSplit)) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Invalid split quantity.',
                ]);
            }

            $splitQty = round($quantityToSplit, 4);

            if ($splitQty <= 0) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Quantity to split must be greater than zero.',
                ]);
            }

            if ($requestedQty <= 0 || $splitQty >= $requestedQty) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Split quantity must be less than the original requested quantity.',
                ]);
            }

            if (
                $approvedQty < 0
                || $approvedQty > $requestedQty
                || $remainingQty < 0
                || $remainingQty > $requestedQty
                || $assignedQty < 0
                || $assignedQty > $requestedQty
            ) {
                throw ValidationException::withMessages([
                    'splitQty' => 'Existing quantity values are invalid. Please review this AMR item first.',
                ]);
            }

            // Block items already referenced by PO,
            // including soft-deleted PO items.
            $hasPurchaseOrderReference = $this->db
                ->table('purchase_order_items')
                ->where('assignment_material_requisition_item_id', $item->id)
                ->exists();

            if ($hasPurchaseOrderReference) {
                throw ValidationException::withMessages([
                    'splitQty' => 'This item cannot be split because it has been referenced by a Purchase Order.',
                ]);
            }

            /*
             * Quantity allocation — Option B.
             *
             * Requested 10, Assigned 6, Split 5:
             * Original: Requested 5, Assigned 5
             * New:      Requested 5, Assigned 1
             */

            $originalRequestedQty = round(
                $requestedQty - $splitQty,
                4
            );

            $newApprovedQty = round(
                min($approvedQty, $splitQty),
                4
            );

            $originalApprovedQty = round(
                $approvedQty - $newApprovedQty,
                4
            );

            $newRemainingQty = round(
                min($remainingQty, $splitQty),
                4
            );

            $originalRemainingQty = round(
                $remainingQty - $newRemainingQty,
                4
            );

            $originalAssignedQty = round(
                min($assignedQty, $originalRequestedQty),
                4
            );

            $newAssignedQty = round(
                $assignedQty - $originalAssignedQty,
                4
            );

            /*
             * Recalculate original row commercial values.
             * Preserve discount proportionally to assigned quantity.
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

            $subTotal = round(
                max(0, $grossAmount - $discountAmount),
                2
            );

            $netAmount = $subTotal;

            $taxAmount = round(
                $subTotal * ($taxPercent / 100),
                2
            );

            $tax = $item->tax_id
                ? \App\Models\TaxMaster::query()->find($item->tax_id)
                : null;

            $grandTotal = $subTotal;

            if ($tax) {
                if ($tax->is_withholding) {
                    $grandTotal -= $taxAmount;
                } else {
                    $grandTotal += $taxAmount;
                }
            }

            $grandTotal = round($grandTotal, 2);

            // Update original AMR item; preserve its ID.
            $item->forceFill([
                'requested_qty' => $originalRequestedQty,
                'approved_qty' => $originalApprovedQty,
                'remaining_qty' => $originalRemainingQty,
                'assigned_qty' => $originalAssignedQty,

                'gross_amount' => $grossAmount,
                'net_amount' => $netAmount,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'line_total' => $subTotal,
                'grand_total' => $grandTotal,
                'updated_by' => $actorId,
            ])->save();

            // Create new AMR item with independent commercial data.
            $newItem = new AssignmentMaterialRequisitionItem();

            $newItem->forceFill([
                'assignment_material_requisition_id' => $assignment->id,

                // Preserve source MR item reference.
                'purchase_requisition_item_id' => $item->purchase_requisition_item_id,
                'direct_market_item_id' => $item->direct_market_item_id,

                // Item snapshot.
                'item_id' => $item->item_id,
                'item_code' => $item->item_code,
                'item_name' => $item->item_name,
                'item_description' => $item->item_description,
                'specification' => $item->specification,

                // UOM snapshot.
                'uom_id' => $item->uom_id,
                'uom_code' => $item->uom_code,
                'uom_name' => $item->uom_name,

                // Warehouse snapshot.
                'warehouse_id' => $item->warehouse_id,
                'warehouse_code' => $item->warehouse_code,
                'warehouse_name' => $item->warehouse_name,

                // Quantity.
                'requested_qty' => $splitQty,
                'approved_qty' => $newApprovedQty,
                'remaining_qty' => $newRemainingQty,
                'assigned_qty' => $newAssignedQty,

                // Requirement snapshot.
                'required_date' => $item->required_date,
                'delivery_location' => $item->delivery_location,

                // Independent supplier and commercial data.
                'supplier_id' => null,
                'unit_price' => 0,
                'quotation_number' => null,
                'quotation_date' => null,
                'lead_time_days' => null,
                'delivery_date' => null,

                'gross_amount' => 0,
                'net_amount' => 0,

                'discount_percent' => 0,
                'discount_amount' => 0,

                'tax_id' => null,
                'tax_name' => null,
                'tax_percent' => 0,
                'tax_amount' => 0,

                'line_total' => 0,
                'grand_total' => 0,

                // Preserve descriptive information.
                'buyer_notes' => $item->buyer_notes,
                'remarks' => $item->remarks,

                'is_selected_supplier' => false,

                // New row workflow.
                'status' => AssignmentMaterialRequisitionItem::STATUS_DRAFT,
                'approval_status' => AssignmentMaterialRequisitionItem::APPROVAL_PENDING,
                'is_split_item' => true,

                // Audit.
                'created_by' => $actorId,
                'updated_by' => null,
            ]);

            $newItem->save();

            // Match existing AMR update behavior: Draft -> Updated.
            if (
                $assignment->status === AssignmentMaterialRequisition::STATUS_DRAFT
            ) {
                $assignment->update([
                    'status' => AssignmentMaterialRequisition::STATUS_UPDATED,
                    'updated_by' => $actorId,
                ]);
            }

            return $newItem->fresh();
        });
    }

    /**
    * Split selected items into a new Assignment Material Requisition.
    *
    * Existing item IDs are preserved.
    * Source assignment workflow remains unchanged.
    */
    public function splitItems(
    int $assignmentId,
    array $itemIds,
    ): AssignmentMaterialRequisition {

        return $this->db->transaction(function () use (
            $assignmentId,
            $itemIds,
        ): AssignmentMaterialRequisition {

            /*
            |--------------------------------------------------------------------------
            | Lock Source Assignment
            |--------------------------------------------------------------------------
            */

            $assignment = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            /*
            |--------------------------------------------------------------------------
            | Authorization
            |--------------------------------------------------------------------------
            */

            $actorId = auth()->id();

            if ($actorId === null) {
                throw new RuntimeException(
                    'Authenticated user is required to split Assignment Material Requisition.'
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
                        'items' => 'Invalid Assignment Material Requisition item selection.',
                    ]);
                }
            }

            $selectedIds = collect($itemIds)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            /*
            |--------------------------------------------------------------------------
            | Lock Source Items
            |--------------------------------------------------------------------------
            */

            $sourceItems = AssignmentMaterialRequisitionItem::query()
                ->where(
                    'assignment_material_requisition_id',
                    $assignment->id,
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $selectedItems = $sourceItems
                ->whereIn('id', $selectedIds);

            if ($selectedItems->count() !== $selectedIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected items do not belong to this assignment.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Preserve At Least One Source Item
            |--------------------------------------------------------------------------
            */

            if (
                $sourceItems->count()
                - $selectedItems->count()
                < 1
            ) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must remain in the original assignment.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Block Items Referenced by Purchase Orders
            |--------------------------------------------------------------------------
            |
            | Query the database table directly so soft-deleted PO items
            | are also included in the reference check.
            |
            */

            $referencedItemIds = $this->db
                ->table('purchase_order_items')
                ->whereIn(
                    'assignment_material_requisition_item_id',
                    $selectedIds->all(),
                )
                ->pluck('assignment_material_requisition_item_id')
                ->unique()
                ->values();

            if ($referencedItemIds->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Item cannot be split because it has been referenced by a Purchase Order.',
                ]);
            }

            /*
             |--------------------------------------------------------------------------
             | Validate Source MR Level 1 Approval Evidence
             |--------------------------------------------------------------------------
             |
             | MR Level 1 is already approved before AMR is created.
             | The overall MR approval transaction remains PENDING until
             | the new AMR is submitted and activates the next level.
             |
             */

            $sourcePurchaseRequisition = PurchaseRequisition::query()
                ->lockForUpdate()
                ->findOrFail((int) $assignment->purchase_requisition_id);

            if (
                $sourcePurchaseRequisition->status
                !== PurchaseRequisition::STATUS_APPROVED
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Source Material Requisition must be Approved before splitting.',
                ]);
            }

            $sourceApproval = ApprovalTransaction::query()
                ->where('document_type', 'MATERIAL_REQUISITION')
                ->where('document_id', $sourcePurchaseRequisition->id)
                ->where('status', 'PENDING')
                ->where('current_level', 1)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (
                ! $sourceApproval
                || ! $sourceApproval->submitted_at
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Pending Material Requisition approval history at Level 1 could not be found.',
                ]);
            }

            $sourceApprovalStep = ApprovalTransactionStep::query()
                ->where('approval_transaction_id', $sourceApproval->id)
                ->where('approval_level', 1)
                ->where('status', 'APPROVED')
                ->lockForUpdate()
                ->first();

            if (
                ! $sourceApprovalStep
                || ! $sourceApprovalStep->acted_at
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Approved Material Requisition Level 1 snapshot is incomplete and cannot be inherited.',
                ]);
            }

            // Generate new MR Header and Number.
            // PurchaseRequisitionObserver will generate the new PR Number.
            $newPurchaseRequisition = new PurchaseRequisition();

            $newPurchaseRequisition->forceFill([
                'company_id' => $assignment->company_id,
                'business_unit_id' => $assignment->business_unit_id,
                'branch_id' => $assignment->branch_id,
                'department_id' => $assignment->department_id,
                'section_id' => $assignment->section_id,
                'cost_center_id' => $assignment->cost_center_id,
                'warehouse_id' => $assignment->warehouse_id,
                'allocation_journal_id' => $assignment->purchaseRequisition?->allocation_journal_id,
                'requirement_type' => $assignment->purchaseRequisition?->requirement_type,
                'currency_id' => $assignment->currency_id,
                'exchange_rate' => $assignment->exchange_rate,
                'delivery_location' => $assignment->delivery_location,
                'reference_no' => $assignment->reference_no,
                'remarks' => $assignment->remarks,
                'request_date' => $assignment->request_date,
                'material_type' => $assignment->purchaseRequisition?->material_type,
                'required_date' => $assignment->required_date,
                'priority' => $assignment->priority,
                'requester_id' => $assignment->requester_id,
                // Level 1 is inherited as approved; MR remains eligible
                // for AMR submission and subsequent approval levels.
                'status' => PurchaseRequisition::STATUS_APPROVED,
                'created_by' => $actorId,
            ]);

            $newPurchaseRequisition->save();

            /*
             |--------------------------------------------------------------------------
             | Inherit MR Approval Level 1 Snapshot
             |--------------------------------------------------------------------------
             |
             | Keep the new transaction PENDING at Level 1. AMR Submit will
             | activate Level 2 using the existing approval service.
             |
             */

            $newApproval = ApprovalTransaction::query()->create([
                'approval_master_id' => $sourceApproval->approval_master_id,
                'document_type' => 'MATERIAL_REQUISITION',
                'document_id' => $newPurchaseRequisition->id,
                'document_no' => $newPurchaseRequisition->pr_no,
                'current_level' => 1,
                'status' => 'PENDING',
                'submitted_at' => $sourceApproval->submitted_at,
                'completed_at' => null,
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

            // Create new MR Items and relink selected AMR Items.
            $oldPurchaseRequisitionItems = [];

            foreach ($selectedItems as $item) {
                $oldItemId = $item->purchase_requisition_item_id;

                $oldPurchaseRequisitionItem = PurchaseRequisitionItem::query()
                    ->lockForUpdate()
                    ->find($oldItemId);

                if (! $oldPurchaseRequisitionItem) {
                    throw ValidationException::withMessages([
                        'items' => 'The original Purchase Requisition Item could not be found.',
                    ]);
                }

                $activeAmrReferences = AssignmentMaterialRequisitionItem::query()
                    ->where('purchase_requisition_item_id', $oldItemId)
                    ->pluck('id');

                if (
                    $activeAmrReferences->count() !== 1
                    || (int) $activeAmrReferences->first() !== (int) $item->id
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'The original Purchase Requisition Item is referenced by another active AMR Item and cannot be split.',
                    ]);
                }

                $newPurchaseRequisitionItem = new PurchaseRequisitionItem();

                $newPurchaseRequisitionItem->forceFill([
                    'purchase_requisition_id' => $newPurchaseRequisition->id,
                    'requirement_type' => $oldPurchaseRequisitionItem->requirement_type,
                    'item_id' => $oldPurchaseRequisitionItem->item_id,
                    'uom_id' => $oldPurchaseRequisitionItem->uom_id,
                    'warehouse_id' => $oldPurchaseRequisitionItem->warehouse_id,
                    'allocation_journal_id' => $oldPurchaseRequisitionItem->allocation_journal_id,
                    'expense_account_id' => $oldPurchaseRequisitionItem->expense_account_id,
                    'quantity' => $oldPurchaseRequisitionItem->quantity,
                    'estimated_unit_price' => $oldPurchaseRequisitionItem->estimated_unit_price,
                    'required_date' => $oldPurchaseRequisitionItem->required_date,
                    'remarks' => $oldPurchaseRequisitionItem->remarks,
                    // Preserve the approved business state of the source MR item.
                    'status' => $oldPurchaseRequisitionItem->status,
                    'created_by' => $actorId,
                ]);

                $newPurchaseRequisitionItem->save();

                $oldPurchaseRequisitionItems[$oldItemId] = $oldPurchaseRequisitionItem;

                $item->purchase_requisition_item_id = $newPurchaseRequisitionItem->id;
                $item->status = AssignmentMaterialRequisitionItem::STATUS_DRAFT;
                $item->approval_status = AssignmentMaterialRequisitionItem::APPROVAL_PENDING;
                $item->updated_by = $actorId;
            }

            // Generate new AMR Number.
            $documentNumber = $this->numberingService->generate(
                documentType: TransactionNumbering::DOC_ASSIGNMENT_MATERIAL,
                companyId: $assignment->company_id,
                businessUnitId: $assignment->business_unit_id,
                branchId: $assignment->branch_id,
                departmentId: $assignment->department_id,
            );

            // Create New AMR Header.
            $newAssignment = $this->model->create([
                'document_no' => $documentNumber,
                'document_date' => today(),
                'purchase_requisition_id' => $newPurchaseRequisition->id,
                'pr_number' => $newPurchaseRequisition->pr_no,
                'company_id' => $assignment->company_id,
                'business_unit_id' => $assignment->business_unit_id,
                'branch_id' => $assignment->branch_id,
                'department_id' => $assignment->department_id,
                'section_id' => $assignment->section_id,
                'cost_center_id' => $assignment->cost_center_id,
                'warehouse_id' => $assignment->warehouse_id,
                'shipping_address_id' => $assignment->shipping_address_id,
                'currency_id' => $assignment->currency_id,
                'exchange_rate' => $assignment->exchange_rate,
                'requester_id' => $assignment->requester_id,
                'request_date' => $assignment->request_date,
                'required_date' => $assignment->required_date,
                'priority' => $assignment->priority,
                'reference_no' => $assignment->reference_no,
                'delivery_location' => $assignment->delivery_location,
                'payment_instruction' => $assignment->payment_instruction,
                'assigned_to' => $assignment->assigned_to,
                'assigned_by' => $actorId,
                'assigned_at' => now(),
                'status' => AssignmentMaterialRequisition::STATUS_DRAFT,
                'remarks' => $assignment->remarks,
                'created_by' => $actorId,
            ]);

            // Move selected AMR Items while preserving their existing IDs and snapshots.
            foreach ($selectedItems as $item) {
                $item->assignment_material_requisition_id = $newAssignment->id;
                $item->save();
            }

            // Soft-delete original MR Items after all AMR references have moved.
            foreach ($oldPurchaseRequisitionItems as $oldItem) {
                $oldItem->updated_by = $actorId;
                $oldItem->deleted_by = $actorId;
                $oldItem->save();
                $oldItem->delete();
            }

            /*
             |--------------------------------------------------------------------------
             | Reset Both AMR Headers to Draft
             |--------------------------------------------------------------------------
             |
             | The split creates two independently editable AMRs. The
             | inherited MR Level 1 approval remains in each MR transaction.
             |
             */

            $assignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_DRAFT,
                'updated_by' => $actorId,
            ]);

            $newAssignment->update([
                'status' => AssignmentMaterialRequisition::STATUS_DRAFT,
                'updated_by' => $actorId,
            ]);

            return $newAssignment->fresh(['items', 'purchaseRequisition']);

        });
    }

    /**
     * Copy Purchase Requisition header into Assignment snapshot.
     */
    protected function copyHeaderSnapshot(
        AssignmentMaterialRequisition $assignment,
        PurchaseRequisition $purchaseRequisition,
    ): void {

        $assignment->fill([

            /*
            |--------------------------------------------------------------------------
            | Purchase Requisition Snapshot
            |--------------------------------------------------------------------------
            */

            'pr_number'         => $purchaseRequisition->pr_no,

            'company_id'        => $purchaseRequisition->company_id,
            'business_unit_id'  => $purchaseRequisition->business_unit_id,
            'branch_id'         => $purchaseRequisition->branch_id,
            'department_id'     => $purchaseRequisition->department_id,
            'section_id'        => $purchaseRequisition->section_id,
            'cost_center_id'    => $purchaseRequisition->cost_center_id,
            'warehouse_id'      => $purchaseRequisition->warehouse_id,

            'requester_id'      => $purchaseRequisition->requester_id,

            'request_date'      => $purchaseRequisition->request_date,
            'required_date'     => $purchaseRequisition->required_date,

            'priority'          => $purchaseRequisition->priority,
            'reference_no'      => $purchaseRequisition->reference_no,
            'delivery_location' => $purchaseRequisition->delivery_location,

            'remarks'           => $purchaseRequisition->remarks,

        ]);
        $assignment->save();

    }

}