<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\GoodsIssue;
use App\Models\InventoryStockMovement;
use App\Models\ItemStock;
use App\Models\StoreRequest;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Illuminate\Support\Facades\Gate;

use App\Models\GoodsIssueItem;
use App\Models\TransactionNumbering;
use App\Models\User;
use App\Services\Numbering\NumberingService;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class GoodsIssueService
{
    public function __construct(
        protected GoodsIssueAuditService $auditService,
        protected StoreRequestAuditService $storeRequestAuditService,
        protected GoodsIssueAccessService $goodsIssueAccessService,
        protected NumberingService $numberingService,
    ) {
    }

    /**
     * Create a Draft Goods Issue from an eligible Store Request.
     *
     * GI creation does not consume or reserve stock.
     * Stock and SR issued quantities are updated only on completion.
     */
    public function createFromStoreRequest(
        int $storeRequestId,
        array $items,
        int $actorId,
        ?string $remarks = null,
    ): GoodsIssue {
        return DB::transaction(function () use (
            $storeRequestId,
            $items,
            $actorId,
            $remarks,
        ): GoodsIssue {
            $actor = User::query()->findOrFail($actorId);

            Gate::forUser($actor)->authorize(
                'create',
                GoodsIssue::class,
            );            

            if (! $actor->is_active && ! $actor->isSuperAdmin()) {
                throw new RuntimeException(
                    'Inactive users cannot create Goods Issue.'
                );
            }

            $storeRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($storeRequestId);

            if (! $this->goodsIssueAccessService->canOperateStoreRequest(
                $storeRequest,
                $actor,
            )) {
                throw new RuntimeException(
                    'You are not authorized to create Goods Issue '
                    . 'for this Store Request or its Warehouse/Branch is inactive.'
                );
            }

            if (! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)) {
                throw new RuntimeException(
                    'Only APPROVED or PARTIALLY ISSUED Store Requests can create Goods Issue.'
                );
            }

            if (
                (int) $actor->company_id !== (int) $storeRequest->company_id
                && ! $actor->isSuperAdmin()
            ) {
                throw new RuntimeException(
                    'Store Request belongs to another Company.'
                );
            }

            if (empty($items)) {
                throw new RuntimeException(
                    'Goods Issue must contain at least one item.'
                );
            }

            $srItems = $storeRequest->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $duplicateItemIds = $srItems
                ->groupBy('item_id')
                ->filter(fn ($rows) => $rows->count() > 1)
                ->keys();

            if ($duplicateItemIds->isNotEmpty()) {
                throw new RuntimeException(
                    'Store Request contains duplicate item IDs: '
                    . $duplicateItemIds->implode(', ')
                    . '. Each item must appear only once.'
                );
            }

            $srItems = $srItems->keyBy('id');

            $validatedItems = collect();
            $usedItemIds = [];

            foreach ($items as $row) {
                $srItemId = (int) ($row['store_request_item_id'] ?? 0);
                $rawQty = $row['issue_qty'] ?? null;

                if (
                    $srItemId < 1
                    || ! is_numeric($rawQty)
                    || ! is_finite((float) $rawQty)
                ) {
                    throw new RuntimeException(
                        'Invalid Goods Issue item data.'
                    );
                }

                if (isset($usedItemIds[$srItemId])) {
                    throw new RuntimeException(
                        "Duplicate Store Request item [{$srItemId}]."
                    );
                }

                $usedItemIds[$srItemId] = true;

                $srItem = $srItems->get($srItemId);

                if (! $srItem) {
                    throw new RuntimeException(
                        "Store Request item [{$srItemId}] does not belong to this Store Request."
                    );
                }

                $issueQty = (float) $rawQty;

                if (
                    $issueQty <= 0
                    || abs($issueQty - round($issueQty, 4)) > 0.0000001
                ) {
                    throw new RuntimeException(
                        "Invalid issue quantity for item [{$srItem->item_id}]. Maximum precision is 4 decimal places."
                    );
                }

                $issueQty = round($issueQty, 4);
                $outstandingQty = round(
                    (float) $srItem->outstanding_qty,
                    4
                );

                if ($issueQty > $outstandingQty + 0.0000001) {
                    throw new RuntimeException(
                        "Issue quantity exceeds outstanding quantity for item [{$srItem->item_id}]."
                    );
                }

                $itemRemarks = isset($row['remarks'])
                    ? trim((string) $row['remarks'])
                    : '';

                $validatedItems->push([
                    'sr_item' => $srItem,
                    'issue_qty' => $issueQty,
                    'remarks' => $itemRemarks !== '' ? $itemRemarks : null,
                ]);
            }

            $giNo = $this->numberingService->generateCompanyWide(
                TransactionNumbering::DOC_GOODS_ISSUE,
                (int) $storeRequest->company_id,
                (int) $storeRequest->department_id,
            );

            $goodsIssue = GoodsIssue::query()->create([
                'gi_no' => $giNo,
                'company_id' => $storeRequest->company_id,
                'department_id' => $storeRequest->department_id,
                'warehouse_id' => $storeRequest->warehouse_id,
                'store_request_id' => $storeRequest->id,
                'gi_date' => now()->toDateString(),
                'status' => GoodsIssue::STATUS_DRAFT,
                'remarks' => $remarks,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $this->auditService->record(
                $goodsIssue,
                'CREATED',
                null,
                null,
                [
                    'gi_no' => $giNo,
                    'store_request_id' => $storeRequest->id,
                    'warehouse_id' => $storeRequest->warehouse_id,
                    'status' => GoodsIssue::STATUS_DRAFT,
                ],
                null,
                'Goods Issue created from Store Request.',
                [
                    'actor_id' => $actorId,
                ],
                $actorId,
            );

            foreach ($validatedItems as $row) {
                $srItem = $row['sr_item'];

                $giItem = GoodsIssueItem::query()->create([
                    'goods_issue_id' => $goodsIssue->id,
                    'store_request_item_id' => $srItem->id,
                    'item_id' => $srItem->item_id,
                    'uom_id' => $srItem->uom_id,
                    'issue_qty' => $row['issue_qty'],
                    'remarks' => $row['remarks'],
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);

                $this->auditService->record(
                    $goodsIssue,
                    'ITEM_ADDED',
                    $giItem,
                    null,
                    [
                        'store_request_item_id' => $srItem->id,
                        'item_id' => $srItem->item_id,
                        'uom_id' => $srItem->uom_id,
                        'issue_qty' => $row['issue_qty'],
                    ],
                    'issue_qty',
                    'Goods Issue item added.',
                    [
                        'actor_id' => $actorId,
                    ],
                    $actorId,
                );
            }

            return $goodsIssue->fresh([
                'storeRequest',
                'warehouse',
                'items',
                'audits',
            ]);
        });
    }

    /**
     * Update a Draft Goods Issue.
     *
     * Updating a draft does not modify inventory stock,
     * reservations, or Store Request issued quantities.
     */
    public function update(
        int $goodsIssueId,
        array $items,
        int $actorId,
        ?string $remarks = null,
    ): GoodsIssue {
        return DB::transaction(function () use (
            $goodsIssueId,
            $items,
            $actorId,
            $remarks,
        ): GoodsIssue {
            $goodsIssue = GoodsIssue::query()
                ->lockForUpdate()
                ->findOrFail($goodsIssueId);

            $actor = User::query()->findOrFail($actorId);

            Gate::forUser($actor)->authorize(
                'update',
                $goodsIssue,
            );

            if (! $goodsIssue->isDraft()) {
                throw new RuntimeException(
                    'Only a DRAFT Goods Issue can be updated.'
                );
            }

            if (! $actor->is_active && ! $actor->isSuperAdmin()) {
                throw new RuntimeException(
                    'Inactive users cannot update Goods Issue.'
                );
            }

            if (empty($items)) {
                throw ValidationException::withMessages([
                    'items' => 'Goods Issue must contain at least one item.',
                ]);
            }

            $storeRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($goodsIssue->store_request_id);

            if (! $this->goodsIssueAccessService->canAccessStoreRequest(
                $storeRequest,
                $actor,
            )) {
                throw new RuntimeException(
                    'You are not authorized to update this Goods Issue.'
                );
            }

            if (! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)) {
                throw new RuntimeException(
                    'Source Store Request is no longer eligible for Goods Issue.'
                );
            }

            if (
                (int) $goodsIssue->company_id !== (int) $storeRequest->company_id
                || (int) $goodsIssue->department_id !== (int) $storeRequest->department_id
                || (int) $goodsIssue->warehouse_id !== (int) $storeRequest->warehouse_id
            ) {
                throw new RuntimeException(
                    'Goods Issue organization or warehouse does not match its Store Request.'
                );
            }

            $srItems = $storeRequest->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $existingItems = $goodsIssue->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('store_request_item_id');

            $validatedItems = collect();
            $usedItemIds = [];

            foreach ($items as $row) {
                $srItemId = (int) ($row['store_request_item_id'] ?? 0);
                $rawQty = $row['issue_qty'] ?? null;

                if (
                    $srItemId < 1
                    || ! is_numeric($rawQty)
                    || ! is_finite((float) $rawQty)
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'Invalid Goods Issue item data.',
                    ]);
                }

                if (isset($usedItemIds[$srItemId])) {
                    throw ValidationException::withMessages([
                        'items' => "Duplicate Store Request item [{$srItemId}].",
                    ]);
                }

                $usedItemIds[$srItemId] = true;

                $srItem = $srItems->get($srItemId);

                if (! $srItem) {
                    throw new RuntimeException(
                        "Store Request item [{$srItemId}] does not belong to this Store Request."
                    );
                }

                $issueQty = (float) $rawQty;

                if (
                    $issueQty <= 0
                    || abs($issueQty - round($issueQty, 4)) > 0.0000001
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Invalid issue quantity for item [{$srItem->item_id}].",
                    ]);
                }

                $issueQty = round($issueQty, 4);
                $outstandingQty = round(
                    (float) $srItem->outstanding_qty,
                    4
                );

                if ($issueQty > $outstandingQty + 0.0000001) {
                    throw ValidationException::withMessages([
                        'items' => "Issue quantity exceeds current outstanding quantity for item [{$srItem->item_id}].",
                    ]);
                }

                $itemRemarks = isset($row['remarks'])
                    ? trim((string) $row['remarks'])
                    : '';

                $validatedItems->push([
                    'sr_item' => $srItem,
                    'issue_qty' => $issueQty,
                    'remarks' => $itemRemarks !== '' ? $itemRemarks : null,
                ]);
            }

            $remarks = is_string($remarks) ? trim($remarks) : null;
            $remarks = $remarks !== '' ? $remarks : null;            

            /*
             * Update document remarks.
             */
            $oldRemarks = $goodsIssue->remarks;

            if ($oldRemarks !== $remarks) {
                $goodsIssue->update([
                    'remarks' => $remarks,
                    'updated_by' => $actorId,
                ]);

                $this->auditService->record(
                    $goodsIssue,
                    'UPDATED',
                    null,
                    ['remarks' => $oldRemarks],
                    ['remarks' => $remarks],
                    'remarks',
                    'Goods Issue remarks updated.',
                    ['actor_id' => $actorId],
                    $actorId,
                );
            }

            /*
             * Remove items no longer present in the form.
             * Audit must be recorded before physical deletion.
             */
            foreach ($existingItems as $srItemId => $giItem) {
                if (! isset($usedItemIds[$srItemId])) {
                    $this->auditService->record(
                        $goodsIssue,
                        'ITEM_REMOVED',
                        $giItem,
                        [
                            'store_request_item_id' => $giItem->store_request_item_id,
                            'item_id' => $giItem->item_id,
                            'uom_id' => $giItem->uom_id,
                            'issue_qty' => (float) $giItem->issue_qty,
                            'remarks' => $giItem->remarks,
                        ],
                        null,
                        'item',
                        'Goods Issue item removed.',
                        ['actor_id' => $actorId],
                        $actorId,
                    );

                    $giItem->delete();
                }
            }

            /*
             * Update existing items or create new items.
             */
            foreach ($validatedItems as $row) {
                $srItem = $row['sr_item'];
                $existing = $existingItems->get($srItem->id);

                $newValues = [
                    'issue_qty' => $row['issue_qty'],
                    'remarks' => $row['remarks'],
                ];

                if ($existing) {
                    $oldValues = [
                        'issue_qty' => (float) $existing->issue_qty,
                        'remarks' => $existing->remarks,
                    ];

                    if ($oldValues !== $newValues) {
                        $existing->update([
                            'issue_qty' => $row['issue_qty'],
                            'remarks' => $row['remarks'],
                            'updated_by' => $actorId,
                        ]);

                        $this->auditService->record(
                            $goodsIssue,
                            'ITEM_UPDATED',
                            $existing,
                            $oldValues,
                            $newValues,
                            'item',
                            'Goods Issue item updated.',
                            ['actor_id' => $actorId],
                            $actorId,
                        );
                    }

                    continue;
                }

                $giItem = GoodsIssueItem::query()->create([
                    'goods_issue_id' => $goodsIssue->id,
                    'store_request_item_id' => $srItem->id,
                    'item_id' => $srItem->item_id,
                    'uom_id' => $srItem->uom_id,
                    'issue_qty' => $row['issue_qty'],
                    'remarks' => $row['remarks'],
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);

                $this->auditService->record(
                    $goodsIssue,
                    'ITEM_ADDED',
                    $giItem,
                    null,
                    [
                        'store_request_item_id' => $srItem->id,
                        'item_id' => $srItem->item_id,
                        'uom_id' => $srItem->uom_id,
                        'issue_qty' => $row['issue_qty'],
                        'remarks' => $row['remarks'],
                    ],
                    'item',
                    'Goods Issue item added during update.',
                    ['actor_id' => $actorId],
                    $actorId,
                );
            }

            /*
             * Update document timestamp and actor.
             */
            $goodsIssue->update([
                'updated_by' => $actorId,
            ]);

            return $goodsIssue->fresh([
                'storeRequest',
                'warehouse',
                'items',
                'audits',
            ]);
        });
    }


    /**
     * Prepare a Draft Goods Issue for recipient handover.
     *
     * Generates a permanent QR token and locks the document
     * in AWAITING_RECEIPT status.
     *
     * The raw token is returned once and must never be stored.
     *
     * @return array{
     *     goodsIssue: GoodsIssue,
     *     token: string
     * }
     */


    public function prepareForHandover(
        int $goodsIssueId,
        int $actorId,
    ): array {
        $qrCodePath = null;

        try {
            return DB::transaction(function () use (
                $goodsIssueId,
                $actorId,
                &$qrCodePath,
            ): array {
                $goodsIssue = GoodsIssue::query()
                    ->lockForUpdate()
                    ->findOrFail($goodsIssueId);

                $actor = User::query()->findOrFail($actorId);

                Gate::forUser($actor)->authorize(
                    'complete',
                    $goodsIssue,
                );

                if (! $goodsIssue->canGenerateQr()) {
                    throw new RuntimeException(
                        'Only a DRAFT Goods Issue with items can generate QR.'
                    );
                }

                $storeRequest = StoreRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($goodsIssue->store_request_id);

                if (! $this->goodsIssueAccessService->canOperateStoreRequest(
                    $storeRequest,
                    $actor,
                )) {
                    throw new RuntimeException(
                        'You are not authorized to prepare this Goods Issue '
                        . 'or its Warehouse/Branch is inactive.'
                    );
                }

                if (! in_array($storeRequest->status, [
                    StoreRequest::STATUS_APPROVED,
                    StoreRequest::STATUS_PARTIALLY_ISSUED,
                ], true)) {
                    throw new RuntimeException(
                        'Store Request is not eligible for Goods Issue.'
                    );
                }

                if (
                    (int) $goodsIssue->company_id !== (int) $storeRequest->company_id
                    || (int) $goodsIssue->department_id !== (int) $storeRequest->department_id
                    || (int) $goodsIssue->warehouse_id !== (int) $storeRequest->warehouse_id
                ) {
                    throw new RuntimeException(
                        'Goods Issue organization or warehouse does not match its Store Request.'
                    );
                }

                $token = Str::random(64);

                $receiptUrl = url(
                    '/goods-issue/receive/' . $token
                );

                $qrSvg = (string) QrCode::format('svg')
                    ->size(320)
                    ->errorCorrection('H')
                    ->margin(2)
                    ->generate($receiptUrl);

                if (! is_string($qrSvg) || $qrSvg === '') {
                    throw new RuntimeException(
                        'Unable to generate Goods Issue QR code.'
                    );
                }

                $qrCodePath = 'goods-issues/qr/'
                    . Str::uuid()
                    . '.svg';

                if (! Storage::disk('local')->put(
                    $qrCodePath,
                    $qrSvg,
                )) {
                    throw new RuntimeException(
                        'Unable to store Goods Issue QR code.'
                    );
                }

                $oldStatus = $goodsIssue->status;

                $goodsIssue->update([
                    'status' => GoodsIssue::STATUS_AWAITING_RECEIPT,
                    'qr_token_hash' => hash('sha256', $token),
                    'qr_code_path' => $qrCodePath,
                    'qr_generated_at' => now(),
                    'updated_by' => $actorId,
                ]);

                $this->auditService->record(
                    $goodsIssue,
                    'READY_FOR_HANDOVER',
                    null,
                    ['status' => $oldStatus],
                    ['status' => GoodsIssue::STATUS_AWAITING_RECEIPT],
                    'status',
                    'Goods Issue prepared for recipient handover.',
                    [
                        'actor_id' => $actorId,
                        'store_request_id' => $storeRequest->id,
                        'qr_generated_at' => $goodsIssue->qr_generated_at?->toDateTimeString(),
                    ],
                    $actorId,
                );

                return [
                    'goodsIssue' => $goodsIssue->fresh([
                        'items',
                        'storeRequest',
                        'warehouse',
                    ]),
                    'token' => $token,
                    'receiptUrl' => $receiptUrl,
                    'qrCodePath' => $qrCodePath,
                ];
            });
        } catch (\Throwable $exception) {
            if ($qrCodePath !== null) {
                Storage::disk('local')->delete($qrCodePath);
            }

            throw $exception;
        }
    }

    /**
     * Confirm Goods Issue receipt using its QR token.
     *
     * Signature is validated as PNG and stored privately.
     * Inventory posting and receipt confirmation are atomic.
     */
    public function confirmReceiptByQr(
        string $token,
        string $recipientName,
        string $recipientIdentifier,
        string $signatureData,
    ): GoodsIssue {
        $recipientName = trim($recipientName);
        $recipientIdentifier = trim($recipientIdentifier);

        if (! preg_match('/^[A-Za-z0-9]{64}$/D', $token)) {
            throw ValidationException::withMessages([
                'token' => 'Invalid Goods Issue QR token.',
            ]);
        }

        if ($recipientName === '' || mb_strlen($recipientName) > 255) {
            throw ValidationException::withMessages([
                'recipient_name' => 'Recipient name is required and must not exceed 255 characters.',
            ]);
        }

        if (
            $recipientIdentifier === ''
            || mb_strlen($recipientIdentifier) > 100
        ) {
            throw ValidationException::withMessages([
                'recipient_identifier' => 'Employee ID is required and must not exceed 100 characters.',
            ]);
        }

        if (
            $signatureData === ''
            || strlen($signatureData) > 3_000_000
            || ! preg_match(
                '/\Adata:image\/png;base64,([A-Za-z0-9+\/=\r\n]+)\z/',
                $signatureData,
                $matches,
            )
        ) {
            throw ValidationException::withMessages([
                'signature' => 'A valid PNG signature is required.',
            ]);
        }

        $signatureBinary = base64_decode($matches[1], true);

        if ($signatureBinary === false || strlen($signatureBinary) > 2_000_000) {
            throw ValidationException::withMessages([
                'signature' => 'Signature image is invalid or too large.',
            ]);
        }

        $imageInfo = getimagesizefromstring($signatureBinary);

        if (
            $imageInfo === false
            || ($imageInfo['mime'] ?? null) !== 'image/png'
            || $imageInfo[0] > 3000
            || $imageInfo[1] > 3000
        ) {
            throw ValidationException::withMessages([
                'signature' => 'Signature must be a valid PNG image.',
            ]);
        }

        $signatureHash = hash('sha256', $signatureBinary);
        $signaturePath = null;

        try {
            return DB::transaction(function () use (
                $token,
                $recipientName,
                $recipientIdentifier,
                $signatureBinary,
                $signatureHash,
                &$signaturePath,
            ): GoodsIssue {

                $goodsIssue = GoodsIssue::query()
                    ->where('qr_token_hash', hash('sha256', $token))
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($goodsIssue->isCompleted()) {
                    throw new RuntimeException(
                        'This Goods Issue receipt has already been confirmed.'
                    );
                }

                if (! $goodsIssue->canConfirmReceipt()) {
                    throw new RuntimeException(
                        'Goods Issue is not awaiting recipient confirmation.'
                    );
                }

                $signaturePath = 'goods-issues/signatures/'
                    . Str::uuid()
                    . '.png';

                if (! Storage::disk('local')->put(
                    $signaturePath,
                    $signatureBinary,
                )) {
                    throw new RuntimeException(
                        'Unable to store recipient signature.'
                    );
                }

                $confirmedAt = now();

                $goodsIssue->update([
                    'recipient_name' => $recipientName,
                    'recipient_identifier' => $recipientIdentifier,
                    'recipient_signature_path' => $signaturePath,
                    'recipient_signature_sha256' => $signatureHash,
                    'receipt_confirmed_at' => $confirmedAt,
                    'updated_by' => null,
                ]);

                /*
                 * Posting is executed only after recipient confirmation.
                 * The GI header is already locked by this transaction.
                 */
                $completedGoodsIssue = $this->postGoodsIssueLocked(
                    $goodsIssue,
                    null,
                    GoodsIssue::STATUS_AWAITING_RECEIPT,
                );

                $this->auditService->record(
                    $completedGoodsIssue,
                    'RECEIPT_CONFIRMED',
                    null,
                    [
                        'status' => GoodsIssue::STATUS_AWAITING_RECEIPT,
                    ],
                    [
                        'status' => GoodsIssue::STATUS_COMPLETED,
                        'recipient_name' => $recipientName,
                        'recipient_identifier' => $recipientIdentifier,
                        'signature_sha256' => $signatureHash,
                        'receipt_confirmed_at' => $confirmedAt->toDateTimeString(),
                    ],
                    'receipt',
                    'Recipient confirmed Goods Issue receipt through QR.',
                    [
                        'signature_path' => $signaturePath,
                        'signature_sha256' => $signatureHash,
                    ],
                    null,
                );

                return $completedGoodsIssue->fresh([
                    'items',
                    'storeRequest',
                    'warehouse',
                    'completedBy',
                ]);
            });

        } catch (\Throwable $exception) {
            if ($signaturePath !== null) {
                Storage::disk('local')->delete($signaturePath);
            }

            throw $exception;
        }
    }


    /**
     * Post Goods Issue after the required status has been validated.
     *
     * Must be called inside an active database transaction,
     * with the Goods Issue header already locked.
     */
    private function postGoodsIssueLocked(
        GoodsIssue $goodsIssue,
        ?User $actor,
        string $expectedStatus,
    ): GoodsIssue {
        $actorId = $actor?->id;

        if ($goodsIssue->status !== $expectedStatus) {
            throw new RuntimeException(
                'Goods Issue status is not valid for posting.'
            );
        }

            /*
             * 2. Lock related Store Request header.
             */
            $storeRequest = StoreRequest::query()
                ->lockForUpdate()
                ->findOrFail($goodsIssue->store_request_id);

            $storeRequest->loadMissing('warehouse.branch');

            $warehouse = $storeRequest->warehouse;
            $branch = $warehouse?->branch;

            if (
                ! $warehouse
                || ! $branch
                || ! $warehouse->is_active
                || ! $branch->is_active
                || (int) $warehouse->company_id !== (int) $storeRequest->company_id
                || (int) $branch->company_id !== (int) $warehouse->company_id
                || (int) $warehouse->branch_id !== (int) $branch->getKey()
            ) {
                throw new RuntimeException(
                    'Goods Issue cannot be posted because its Warehouse or Branch is inactive or inconsistent.'
                );
            }

            if (
                $actor !== null
                && ! $this->goodsIssueAccessService->canOperateStoreRequest(
                    $storeRequest,
                    $actor,
                )
            ) {
                throw new RuntimeException(
                    'You are not authorized to complete Goods Issue '
                    . 'or its Warehouse/Branch is inactive.'
                );
            }                

            if (! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)) {
                throw new RuntimeException(
                    'Store Request is not eligible for Goods Issue.'
                );
            }

            /*
             * Ensure GI belongs to the same organization
             * and warehouse as its source SR.
             */
            if (
                (int) $goodsIssue->company_id !== (int) $storeRequest->company_id
                || (int) $goodsIssue->department_id !== (int) $storeRequest->department_id
                || (int) $goodsIssue->warehouse_id !== (int) $storeRequest->warehouse_id
            ) {
                throw new RuntimeException(
                    'Goods Issue organization or warehouse does not match its Store Request.'
                );
            }

            /*
             * 3. Lock Goods Issue items.
             */
            $giItems = $goodsIssue->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($giItems->isEmpty()) {
                throw new RuntimeException(
                    'Goods Issue has no items to complete.'
                );
            }

            /*
             * 4. Lock all active Store Request items
             *    in the same order used by SR reservation.
             */
            $srItems = $storeRequest->items()
                ->orderBy('item_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($srItems->isEmpty()) {
                throw new RuntimeException(
                    'Store Request has no active items.'
                );
            }

            $srItemsById = $srItems->keyBy('id');

            /*
             * 5. Validate GI quantities against outstanding
             *    Store Request quantities.
             */
            $itemIds = collect();
            $issueQtyByItem = [];

            foreach ($giItems as $giItem) {

                $srItem = $srItemsById->get(
                    $giItem->store_request_item_id
                );

                if (! $srItem) {
                    throw new RuntimeException(
                        "Store Request item [{$giItem->store_request_item_id}] "
                        . 'does not belong to this Store Request.'
                    );
                }

                if (
                    (int) $giItem->item_id !== (int) $srItem->item_id
                    || (int) $giItem->uom_id !== (int) $srItem->uom_id
                ) {
                    throw new RuntimeException(
                        "Goods Issue item [{$giItem->id}] does not match "
                        . 'its Store Request item.'
                    );
                }

                $issueQty = round((float) $giItem->issue_qty, 4);
                $outstandingQty = round(
                    (float) $srItem->outstanding_qty,
                    4
                );

                if ($issueQty <= 0) {
                    throw new RuntimeException(
                        "Invalid issue quantity for item [{$giItem->item_id}]."
                    );
                }

                if ($issueQty > $outstandingQty + 0.0000001) {
                    throw new RuntimeException(
                        "Issue quantity exceeds outstanding quantity "
                        . "for item [{$giItem->item_id}]. "
                        . "Outstanding: {$outstandingQty}; "
                        . "Issue: {$issueQty}."
                    );
                }

                /*
                 * Accumulate total issue quantity per item.
                 */
                $itemId = (int) $giItem->item_id;

                $issueQtyByItem[$itemId] = round(
                    ($issueQtyByItem[$itemId] ?? 0) + $issueQty,
                    4
                );

                $itemIds->push($itemId);
            }

            /*
             * 6. Lock stock rows in consistent item order.
             */
            $itemIds = $itemIds
                ->unique()
                ->sort()
                ->values();

            $stocks = ItemStock::query()
                ->where('warehouse_id', $storeRequest->warehouse_id)
                ->whereIn('item_id', $itemIds)
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('item_id');

            /*
             * 7. Validate all stock reservations using
             *    aggregated issue quantity per item.
             *    No stock balance is changed in this section.
             */
            foreach ($issueQtyByItem as $itemId => $totalIssueQty) {
                $stock = $stocks->get($itemId);

                if (! $stock) {
                    throw new RuntimeException(
                        "Stock balance not found for item [{$itemId}]."
                    );
                }

                $onHand = round((float) $stock->qty_on_hand, 4);
                $reserved = round((float) $stock->qty_reserved, 4);

                if (
                    $onHand + 0.0000001 < $totalIssueQty
                    || $reserved + 0.0000001 < $totalIssueQty
                ) {
                    throw new RuntimeException(
                        "Insufficient reserved stock for item [{$itemId}]. "
                        . "Reserved: {$reserved}; "
                        . "Total Issue: {$totalIssueQty}."
                    );
                }
            }

            /*
             * 8. Consume reserved stock and create
             *    inventory movements.
             */
            foreach ($giItems as $giItem) {

                $srItem = $srItemsById->get(
                    $giItem->store_request_item_id
                );

                /** @var ItemStock $stock */
                $stock = $stocks->get($giItem->item_id);

                $issueQty = round((float) $giItem->issue_qty, 4);

                $oldOnHand = round((float) $stock->qty_on_hand, 4);
                $oldReserved = round((float) $stock->qty_reserved, 4);
                $oldAvailable = round((float) $stock->qty_available, 4);

                $newOnHand = round($oldOnHand - $issueQty, 4);
                $newReserved = round($oldReserved - $issueQty, 4);

                /*
                 * Available quantity must remain unchanged.
                 */
                $newAvailable = $oldAvailable;

                if ($newOnHand < 0 || $newReserved < 0) {
                    throw new RuntimeException(
                        "Invalid stock balance for item [{$giItem->item_id}]."
                    );
                }

                if (
                    abs(($newOnHand - $newReserved) - $newAvailable)
                    > 0.0000001
                ) {
                    throw new RuntimeException(
                        "Stock balance inconsistency for item [{$giItem->item_id}]."
                    );
                }

                $stock->update([
                    'qty_on_hand' => $newOnHand,
                    'qty_reserved' => $newReserved,
                    'qty_available' => $newAvailable,
                ]);

                /*
                 * Update cumulative issued quantity on SR item.
                 */
                $oldIssuedQty = round(
                    (float) $srItem->issued_qty,
                    4
                );

                $newIssuedQty = round(
                    $oldIssuedQty + $issueQty,
                    4
                );

                $srItem->update([
                    'issued_qty' => $newIssuedQty,
                    'updated_by' => $actorId,
                ]);

                $this->storeRequestAuditService->record(
                    $storeRequest,
                    'GOODS_ISSUED',
                    $srItem,
                    [
                        'issued_qty' => $oldIssuedQty,
                    ],
                    [
                        'issued_qty' => $newIssuedQty,
                    ],
                    'issued_qty',
                    'Goods Issue completed.',
                    [
                        'goods_issue_id' => $goodsIssue->id,
                        'goods_issue_item_id' => $giItem->id,
                        'gi_no' => $goodsIssue->gi_no,
                        'issue_qty' => $issueQty,
                        'warehouse_id' => $goodsIssue->warehouse_id,
                    ],
                    $actorId
                );                

                /*
                 * Create immutable stock movement.
                 * ISSUE quantity is recorded as positive;
                 * balance_after represents remaining on-hand.
                 */
                InventoryStockMovement::create([
                    'item_id' => $giItem->item_id,
                    'warehouse_id' => $goodsIssue->warehouse_id,

                    'goods_issue_id' => $goodsIssue->id,
                    'goods_issue_item_id' => $giItem->id,

                    'movement_type' => 'ISSUE',
                    'quantity' => $issueQty,

                    'balance_before' => $oldOnHand,
                    'balance_after' => $newOnHand,

                    'reference_type' => GoodsIssue::class,
                    'reference_id' => $goodsIssue->id,

                    'remarks' => $giItem->remarks
                        ?? $goodsIssue->remarks,

                    'created_by' => $actorId,
                    'created_at' => now(),
                ]);

                /*
                 * Goods Issue item audit.
                 */
                $this->auditService->record(
                    $goodsIssue,
                    'ITEM_ISSUED',
                    $giItem,
                    [
                        'issue_qty' => $issueQty,
                        'qty_on_hand' => $oldOnHand,
                        'qty_reserved' => $oldReserved,
                        'qty_available' => $oldAvailable,
                        'sr_issued_qty' => $oldIssuedQty,
                    ],
                    [
                        'issue_qty' => $issueQty,
                        'qty_on_hand' => $newOnHand,
                        'qty_reserved' => $newReserved,
                        'qty_available' => $newAvailable,
                        'sr_issued_qty' => $newIssuedQty,
                    ],
                    'issue_qty',
                    'Goods Issue completed.',
                    [
                        'item_id' => $giItem->item_id,
                        'store_request_item_id' => $srItem->id,
                        'warehouse_id' => $goodsIssue->warehouse_id,
                        'actor_id' => $actorId,
                    ],
                    $actorId
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Determine and update final Store Request status.
            |--------------------------------------------------------------------------
            */
            $allItemsIssued = $storeRequest->items()
                ->whereRaw('ROUND(issued_qty, 4) < ROUND(request_qty, 4)')
                ->doesntExist();

            $newSrStatus = $allItemsIssued
                ? StoreRequest::STATUS_COMPLETED
                : StoreRequest::STATUS_PARTIALLY_ISSUED;

            $oldSrStatus = $storeRequest->status;

            // Simpan perubahan status Store Request.
            $storeRequest->update([
                'status' => $newSrStatus,
                'updated_by' => $actorId,
            ]);

            // Catat audit hanya jika status benar-benar berubah.
            if ($oldSrStatus !== $newSrStatus) {
                $this->storeRequestAuditService->record(
                    $storeRequest,
                    'STATUS_CHANGED',
                    null,
                    ['status' => $oldSrStatus],
                    ['status' => $newSrStatus],
                    'status',
                    'Store Request status updated after Goods Issue completion.',
                    [
                        'goods_issue_id' => $goodsIssue->id,
                        'gi_no' => $goodsIssue->gi_no,
                    ],
                    $actorId
                );
            }

            /*
             * 10. Complete Goods Issue.
             */
            $goodsIssue->update([
                'status' => GoodsIssue::STATUS_COMPLETED,
                'completed_by' => $actorId,
                'completed_at' => now(),
                'updated_by' => $actorId,
            ]);

            /*
             * 11. Document-level audit.
             */
            $this->auditService->record(
                $goodsIssue,
                'COMPLETED',
                null,
                ['status' => $expectedStatus],
                ['status' => GoodsIssue::STATUS_COMPLETED],
                'status',
                'Goods Issue successfully completed.',
                [
                    'store_request_id' => $storeRequest->id,
                    'store_request_status' => $newSrStatus,
                    'actor_id' => $actorId,
                ],
                $actorId
            );

            return $goodsIssue->fresh([
                'items',
                'storeRequest',
                'warehouse',
                'completedBy',
            ]);
    }

    /**
     * Permanently delete a Draft Goods Issue.
     *
     * Deletion does not modify stock, reservation,
     * or Store Request issued quantities.
     *
     * Audit history is preserved with a complete snapshot.
     */
    public function delete(
        int $goodsIssueId,
        int $actorId,
    ): void {
        DB::transaction(function () use (
            $goodsIssueId,
            $actorId,
        ): void {
            $goodsIssue = GoodsIssue::query()
                ->lockForUpdate()
                ->findOrFail($goodsIssueId);

            $actor = User::query()->findOrFail($actorId);

            Gate::forUser($actor)->authorize(
                'delete',
                $goodsIssue,
            );

            if (! $goodsIssue->isDraft()) {
                throw new RuntimeException(
                    'Only a DRAFT Goods Issue can be deleted.'
                );
            }

            /*
             * A DRAFT Goods Issue must never have
             * posted inventory stock movements.
             */
            if ($goodsIssue->stockMovements()->exists()) {
                throw new RuntimeException(
                    'Goods Issue cannot be deleted because stock movements exist.'
                );
            }

            $goodsIssue->load('items');

            /*
             * Preserve the complete document snapshot
             * before physical deletion.
             */
            $headerSnapshot = [
                'id' => $goodsIssue->id,
                'uuid' => $goodsIssue->uuid,
                'gi_no' => $goodsIssue->gi_no,
                'company_id' => $goodsIssue->company_id,
                'department_id' => $goodsIssue->department_id,
                'warehouse_id' => $goodsIssue->warehouse_id,
                'store_request_id' => $goodsIssue->store_request_id,
                'gi_date' => $goodsIssue->gi_date?->toDateString(),
                'status' => $goodsIssue->status,
                'remarks' => $goodsIssue->remarks,
                'created_by' => $goodsIssue->created_by,
                'updated_by' => $goodsIssue->updated_by,
            ];

            $itemsSnapshot = $goodsIssue->items
                ->map(fn (GoodsIssueItem $item): array => [
                    'id' => $item->id,
                    'store_request_item_id' => $item->store_request_item_id,
                    'item_id' => $item->item_id,
                    'uom_id' => $item->uom_id,
                    'issue_qty' => $item->issue_qty,
                    'remarks' => $item->remarks,
                ])
                ->values()
                ->all();

            /*
             * Document-level DELETE audit.
             * Existing audit records remain intact.
             */
            $this->auditService->record(
                $goodsIssue,
                'DELETED',
                null,
                $headerSnapshot,
                null,
                'document',
                'Draft Goods Issue permanently deleted.',
                [
                    'actor_id' => $actorId,
                    'items_snapshot' => $itemsSnapshot,
                    'deleted_at' => now()->toDateTimeString(),
                ],
                $actorId,
            );

            /*
             * Delete child records first because
             * goods_issue_items uses restrictOnDelete().
             */
            $goodsIssue->items()->delete();

            /*
             * Delete document header.
             */
            $goodsIssue->delete();
        });
    }

    /**
     * Cancel a Draft Goods Issue.
     *
     * Cancellation does not modify stock, reservation,
     * or Store Request issued quantities.
     */
    public function cancel(
        int $goodsIssueId,
        string $reason,
        int $actorId,
    ): GoodsIssue {
        return DB::transaction(function () use (
            $goodsIssueId,
            $reason,
            $actorId,
        ): GoodsIssue {
            $goodsIssue = GoodsIssue::query()
                ->lockForUpdate()
                ->findOrFail($goodsIssueId);

            $actor = User::query()->findOrFail($actorId);

            Gate::forUser($actor)->authorize(
                'cancel',
                $goodsIssue,
            );

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'cancellation_reason' =>
                        'Alasan pembatalan wajib diisi.',
                ]);
            }

            if (! $goodsIssue->canCancel()) {
                throw new RuntimeException(
                    'Only a DRAFT Goods Issue can be cancelled.'
                );
            }

            $oldStatus = $goodsIssue->status;
            $cancelledAt = now();

            $goodsIssue->update([
                'status' => GoodsIssue::STATUS_CANCELLED,
                'cancelled_by' => $actorId,
                'cancelled_at' => $cancelledAt,
                'cancellation_reason' => $reason,
                'updated_by' => $actorId,
            ]);

            $this->auditService->record(
                $goodsIssue,
                'CANCELLED',
                null,
                [
                    'status' => $oldStatus,
                ],
                [
                    'status' => GoodsIssue::STATUS_CANCELLED,
                    'cancelled_by' => $actorId,
                    'cancelled_at' => $cancelledAt->toDateTimeString(),
                    'cancellation_reason' => $reason,
                ],
                'status',
                'Goods Issue cancelled.',
                [
                    'previous_status' => $oldStatus,
                    'actor_id' => $actorId,
                ],
                $actorId,
            );

            return $goodsIssue->fresh([
                'items',
                'storeRequest',
                'warehouse',
                'cancelledBy',
                'audits',
            ]);
        });
    }

}