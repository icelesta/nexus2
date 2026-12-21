<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\ChartOfAccount;
use App\Models\StoreRequest;
use App\Models\TransactionNumbering;
use App\Models\Warehouse;
use App\Services\Approval\ApprovalTransactionService;
use App\Services\Numbering\NumberingService;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreRequestService
{
    public function __construct(
        protected StoreRequest $model,
        protected NumberingService $numberingService,
        protected StoreRequestItemService $itemService,
        protected StoreRequestAuditService $auditService,
        protected ApprovalTransactionService $approvalService,
        protected StoreRequestReservationService $reservationService,
        protected DatabaseManager $db,
    ) {}

    /**
     * Create Store Request in DRAFT status.
     */
    public function create(array $data): StoreRequest
    {
        $user = Auth::user();

        if (! $user) {
            throw new RuntimeException(
                'Authenticated user is required to create a Store Request.'
            );
        }

        $this->validateCreate($data, $user);

        return $this->db->transaction(function () use (
            $data,
            $user,
        ): StoreRequest {
            $userId = (int) $user->getKey();

            $documentNumber = $this->numberingService->generate(
                documentType: TransactionNumbering::DOC_STORE_REQUEST,
                companyId: (int) $user->company_id,
                businessUnitId: $user->business_unit_id
                    ? (int) $user->business_unit_id
                    : null,
                branchId: $user->branch_id
                    ? (int) $user->branch_id
                    : null,
                departmentId: $user->department_id
                    ? (int) $user->department_id
                    : null,
            );

            $storeRequest = $this->model->create([
                'uuid' => (string) Str::uuid(),
                'sr_no' => $documentNumber,

                'company_id' => (int) $user->company_id,
                'department_id' => (int) $user->department_id,
                'warehouse_id' => (int) $data['warehouse_id'],
                'allocation_journal_coa_id' => $data['allocation_journal_coa_id'] ?? null,

                'sr_date' => today(),
                'required_date' => $data['required_date'],
                'requester_id' => $userId,

                'priority' => $data['priority']
                    ?? StoreRequest::PRIORITY_NORMAL,

                'purpose' => $data['purpose'] ?? null,
                'status' => StoreRequest::STATUS_DRAFT,

                'created_by' => $userId,
            ]);

            foreach ($data['items'] as $itemData) {
                $this->itemService->create(
                    $storeRequest,
                    $itemData,
                );
            }

            $this->auditService->record(
                storeRequest: $storeRequest,
                eventType: 'CREATED',
                newValue: [
                    'sr_no' => $storeRequest->sr_no,
                    'company_id' => $storeRequest->company_id,
                    'department_id' => $storeRequest->department_id,
                    'warehouse_id' => $storeRequest->warehouse_id,
                    'allocation_journal_coa_id' => $storeRequest->allocation_journal_coa_id,
                    'required_date' => $storeRequest->required_date?->toDateString(),
                    'priority' => $storeRequest->priority,
                    'purpose' => $storeRequest->purpose,
                ],
            );

            return $storeRequest->refresh()->load('items');
        });
    }

    /**
     * Update Store Request header and items while DRAFT.
     *
     * Header and item changes are committed atomically.
     */
    public function update(
        int $id,
        array $data,
    ): StoreRequest {
        return $this->db->transaction(function () use (
            $id,
            $data,
        ): StoreRequest {
            $storeRequest = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            $this->validateDraft($storeRequest);

            $user = Auth::user();

            if (! $user) {
                throw new RuntimeException(
                    'Authenticated user is required to update a Store Request.'
                );
            }

            if (
                ! is_array($data['items'] ?? null)
                || count($data['items']) === 0
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Store Request harus memiliki minimal satu item.',
                ]);
            }

            $this->validateWarehouse(
                (int) $data['warehouse_id'],
                (int) $storeRequest->company_id,
            );

            $warehouseChanged = (int) $storeRequest->warehouse_id
                !== (int) $data['warehouse_id'];

            if ($warehouseChanged) {
                foreach ($data['items'] as $itemData) {
                    if (! is_array($itemData)) {
                        throw ValidationException::withMessages([
                            'items' => 'Format Store Request Item tidak valid.',
                        ]);
                    }

                    // Existing items must be explicitly selected again.
                    if (
                        ! empty($itemData['id'])
                        && ! filter_var(
                            $itemData['average_price_reselected'] ?? false,
                            FILTER_VALIDATE_BOOLEAN,
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'items' => 'Warehouse berubah. Seluruh item yang dipertahankan wajib dipilih ulang melalui Inventory Item Selection.',
                        ]);
                    }
                }
            }

            $this->validateAllocationJournalCoa(
                $data['allocation_journal_coa_id'] ?? null,
                (int) $storeRequest->company_id,
            );
            $oldValue = [
                'warehouse_id' => $storeRequest->warehouse_id,
                'allocation_journal_coa_id' => $storeRequest->allocation_journal_coa_id,
                'required_date' => $storeRequest->required_date?->toDateString(),
                'priority' => $storeRequest->priority,
                'purpose' => $storeRequest->purpose,
            ];

            $storeRequest->update([
                'warehouse_id' => (int) $data['warehouse_id'],
                'allocation_journal_coa_id' => $data['allocation_journal_coa_id'] ?? null,
                'required_date' => $data['required_date'],
                'priority' => $data['priority'],
                'purpose' => $data['purpose'] ?? null,
                'updated_by' => (int) $user->getKey(),
            ]);

            $storeRequest->refresh();

            $this->auditService->record(
                storeRequest: $storeRequest,
                eventType: 'HEADER_UPDATED',
                oldValue: $oldValue,
                newValue: [
                    'warehouse_id' => $storeRequest->warehouse_id,
                    'allocation_journal_coa_id' => $storeRequest->allocation_journal_coa_id,
                    'required_date' => $storeRequest->required_date?->toDateString(),
                    'priority' => $storeRequest->priority,
                    'purpose' => $storeRequest->purpose,
                ],
            );

            /*
             * Synchronize SR Items through the dedicated service.
             */
            $existingItems = $storeRequest->items()
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $submittedItemIds = [];

            foreach ($data['items'] as $itemData) {
                if (! is_array($itemData)) {
                    throw ValidationException::withMessages([
                        'items' => 'Format Store Request Item tidak valid.',
                    ]);
                }

                $itemId = ! empty($itemData['id'])
                    ? (int) $itemData['id']
                    : null;

                if ($itemId !== null) {
                    if (
                        isset($submittedItemIds[$itemId])
                        || ! $existingItems->has($itemId)
                    ) {
                        throw ValidationException::withMessages([
                            'items' => 'Store Request Item tidak valid atau terduplikasi.',
                        ]);
                    }

                    $existingItem = $existingItems->get($itemId);

                    $this->itemService->update(
                        $existingItem,
                        $itemData,
                    );

                    $submittedItemIds[$itemId] = true;

                    continue;
                }

                $newItem = $this->itemService->create(
                    $storeRequest,
                    $itemData,
                );

                $submittedItemIds[(int) $newItem->id] = true;
            }

            /*
             * Soft-delete items removed from the form.
             */
            foreach ($existingItems as $existingItem) {
                if (! isset($submittedItemIds[$existingItem->id])) {
                    $this->itemService->delete($existingItem);
                }
            }

            return $storeRequest->refresh()->load('items');
        });
    }


    /**
     * Submit Store Request for approval.
     */
    public function submit(int $id): StoreRequest
    {
        return $this->db->transaction(function () use ($id): StoreRequest {
            $storeRequest = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            $this->validateDraft($storeRequest);

            if (! $storeRequest->items()->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'Store Request harus memiliki minimal satu item.',
                ]);
            }

            $this->validateWarehouse(
                (int) $storeRequest->warehouse_id,
                (int) $storeRequest->company_id,
            );

            $approvalMaster = $this->approvalService
                ->getActiveMaster('STORE_REQUEST');

            $this->approvalService
                ->validateApproverAvailabilityForDocument(
                    $approvalMaster,
                    'STORE_REQUEST',
                );

            $userId = Auth::id();

            if ($userId === null) {
                throw new RuntimeException(
                    'Authenticated user is required to submit a Store Request.'
                );
            }

            $storeRequest->update([
                'status' => StoreRequest::STATUS_WAITING_APPROVAL,
                'submitted_by' => $userId,
                'submitted_at' => now(),
                'updated_by' => $userId,
            ]);

            $this->approvalService->create(
                documentType: 'STORE_REQUEST',
                documentId: (int) $storeRequest->getKey(),
                documentNo: $storeRequest->sr_no,
                createdBy: $userId,
            );

            $this->auditService->record(
                storeRequest: $storeRequest,
                eventType: 'SUBMITTED',
                newValue: [
                    'status' => StoreRequest::STATUS_WAITING_APPROVAL,
                    'submitted_by' => $userId,
                    'submitted_at' => $storeRequest->submitted_at?->toDateTimeString(),
                ],
            );

            return $storeRequest->refresh()->load('items');
        });
    }

    /**
     * Soft delete Store Request while DRAFT.
     */
    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $storeRequest = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            $this->validateDraft($storeRequest);

            $userId = Auth::id();

            if ($userId === null) {
                throw new RuntimeException(
                    'Authenticated user is required to delete a Store Request.'
                );
            }

            $this->auditService->record(
                storeRequest: $storeRequest,
                eventType: 'DELETED',
                oldValue: [
                    'sr_no' => $storeRequest->sr_no,
                    'status' => $storeRequest->status,
                ],
            );

            $storeRequest->update([
                'deleted_by' => $userId,
            ]);

            $storeRequest->delete();
        });
    }

    /**
     * Cancel Store Request before any Goods Issue.
     *
     * Cancellation, approval closure, reservation release,
     * and audit must be committed atomically.
     */
    public function cancel(
        int $id,
        string $reason,
    ): StoreRequest {
        return $this->db->transaction(function () use (
            $id,
            $reason,
        ): StoreRequest {
            $storeRequest = $this->model
                ->newQuery()
                ->lockForUpdate()
                ->findOrFail($id);

            $user = Auth::user();

            if (! $user) {
                throw new RuntimeException(
                    'Authenticated user is required to cancel a Store Request.'
                );
            }

            \Illuminate\Support\Facades\Gate::authorize(
                'cancel',
                $storeRequest,
            );

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            if (! $storeRequest->canCancel()) {
                throw new RuntimeException(
                    'Store Request cannot be cancelled in its current state.'
                );
            }

            $oldStatus = $storeRequest->status;
            $userId = (int) $user->getKey();

            /*
             * Close pending approval or release remaining reservation.
             */
            if ($oldStatus === StoreRequest::STATUS_WAITING_APPROVAL) {
                $this->approvalService->cancelStoreRequestApproval(
                    (int) $storeRequest->getKey(),
                    $userId,
                    $reason,
                );
            } elseif (in_array($oldStatus, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)) {
                $this->reservationService->release(
                    (int) $storeRequest->getKey(),
                    $userId,
                    $reason,
                );
            } else {
                throw new RuntimeException(
                    'Unsupported Store Request cancellation status.'
                );
            }

            $storeRequest->update([
                'status' => StoreRequest::STATUS_CANCELLED,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'updated_by' => $userId,
            ]);

            $this->auditService->record(
                storeRequest: $storeRequest,
                eventType: 'CANCELLED',
                oldValue: [
                    'status' => $oldStatus,
                ],
                newValue: [
                    'status' => StoreRequest::STATUS_CANCELLED,
                    'cancelled_by' => $userId,
                    'cancelled_at' => $storeRequest->cancelled_at?->toDateTimeString(),
                    'cancellation_reason' => $reason,
                ],
                reason: $reason,
                metadata: [
                    'previous_status' => $oldStatus,
                ],
            );

            return $storeRequest->fresh([
                'items',
                'warehouse',
                'requester',
                'audits',
            ]);
        });
    }

    /**
     * Validate initial Store Request data.
     */
    protected function validateCreate(
        array $data,
        object $user,
    ): void {
        if (
            empty($user->company_id)
            || empty($user->department_id)
        ) {
            throw new RuntimeException(
                'User must have Company and Department assigned before creating a Store Request.'
            );
        }

        if (
            empty($data['required_date'])
            || ! is_array($data['items'] ?? null)
            || count($data['items']) === 0
        ) {
            throw ValidationException::withMessages([
                'items' => 'Required Date dan minimal satu item wajib diisi.',
            ]);
        }

        $this->validateWarehouse(
            (int) ($data['warehouse_id'] ?? 0),
            (int) $user->company_id,
        );

        $this->validateAllocationJournalCoa(
            $data['allocation_journal_coa_id'] ?? null,
            (int) $user->company_id,
        );

        if (! in_array(
            $data['priority'] ?? StoreRequest::PRIORITY_NORMAL,
            [
                StoreRequest::PRIORITY_NORMAL,
                StoreRequest::PRIORITY_URGENT,
            ],
            true,
        )) {
            throw ValidationException::withMessages([
                'priority' => 'Priority tidak valid.',
            ]);
        }
    }

    /**
     * Validate selected Warehouse.
     */
    protected function validateWarehouse(
        int $warehouseId,
        int $companyId,
    ): void {
        $valid = Warehouse::query()
            ->active()
            ->whereKey($warehouseId)
            ->where('company_id', $companyId)
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Warehouse tidak aktif atau bukan milik Company pengguna.',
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

        $userId = Auth::id();

        if (
            $userId === null
            || (int) $storeRequest->created_by !== (int) $userId
        ) {
            throw new RuntimeException(
                'Hanya pembuat Store Request yang dapat mengubah atau menghapus dokumen ini.'
            );
        }
    }

    /**
     * Validate Header Allocation Journal COA.
     */
    protected function validateAllocationJournalCoa(
        mixed $coaId,
        int $companyId,
    ): void {
        if ($coaId === null || $coaId === '') {
            return;
        }

        $valid = ChartOfAccount::query()
            ->whereKey((int) $coaId)
            ->where('company_id', $companyId)
            ->where('account_type', 'Expense')
            ->where('is_active', true)
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'allocation_journal_coa_id' =>
                    'Allocation Journal harus menggunakan COA Expense yang aktif dan berasal dari Company Store Request.',
            ]);
        }
    }

}