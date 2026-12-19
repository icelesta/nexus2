<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Models\ApprovalTransaction;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use Illuminate\Support\Collection;

class DocumentTimelineService
{
    /**
     * Build document journey for a Purchase Order.
     *
     * Read-only service. Does not modify document workflows.
     */
    public function forPurchaseOrder(
        PurchaseOrder $purchaseOrder
    ): array {
        $events = collect();

        /*
        |--------------------------------------------------------------------------
        | SOURCE: ASSIGNMENT MATERIAL REQUISITION
        |--------------------------------------------------------------------------
        */

        $amr = $purchaseOrder
            ->assignmentMaterialRequisition;

        if ($amr) {
            $this->addEvent(
                $events,
                'AMR',
                'AMR Document Created',
                'Assignment Material Requisition',
                $amr->document_date,
                'document',
                $amr->document_no,
            );

            if ($amr->assigned_at) {
                $this->addEvent(
                    $events,
                    'AMR',
                    'AMR Assigned',
                    'Assignment activity recorded',
                    $amr->assigned_at,
                    'completed',
                    $amr->document_no,
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PURCHASE ORDER DOCUMENT
        |--------------------------------------------------------------------------
        */

        $this->addEvent(
            $events,
            'PO',
            'Purchase Order Created',
            'Purchase Order document date',
            $purchaseOrder->document_date,
            'document',
            $purchaseOrder->document_no,
        );

        if ($purchaseOrder->generated_at) {
            $this->addEvent(
                $events,
                'PO',
                'Purchase Order Generated',
                'PO generation timestamp',
                $purchaseOrder->generated_at,
                'completed',
                $purchaseOrder->document_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PURCHASE ORDER APPROVAL
        |--------------------------------------------------------------------------
        */

        $transaction = ApprovalTransaction::query()
            ->where('document_type', 'PURCHASE_ORDER')
            ->where('document_id', $purchaseOrder->getKey())
            ->latest('id')
            ->with([
                'steps' => fn ($query) =>
                    $query->orderBy('approval_level'),
            ])
            ->first();

        if ($transaction) {
            if ($transaction->submitted_at) {
                $this->addEvent(
                    $events,
                    'PO',
                    'PO Submitted for Approval',
                    'Approval transaction submitted',
                    $transaction->submitted_at,
                    'completed',
                    $purchaseOrder->document_no,
                );
            }

            foreach ($transaction->steps as $step) {
                $status = strtoupper(
                    (string) $step->status
                );

                $role = $step->role_name ?: 'Approver';

                $this->addEvent(
                    $events,
                    'PO',
                    'Approval Level ' . $step->approval_level,
                    $role . ' — ' . $status,
                    $step->acted_at,
                    match ($status) {
                        'APPROVED' => 'completed',
                        'REJECTED' => 'rejected',
                        default => 'pending',
                    },
                    $step->remarks,
                );
            }

            if ($transaction->completed_at) {
                $this->addEvent(
                    $events,
                    'PO',
                    'Approval Process Completed',
                    'Approval transaction completed',
                    $transaction->completed_at,
                    'completed',
                    $purchaseOrder->document_no,
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | RECEIVING RECORDS
        |--------------------------------------------------------------------------
        |
        | One PO may have multiple Receiving Records.
        | Only header-level audit events are included.
        |
        */

        $receivingRecords = GoodsReceipt::query()
            ->where(
                'purchase_order_id',
                $purchaseOrder->getKey()
            )
            ->with([
                'audits' => fn ($query) =>
                    $query
                        ->whereNull('goods_receipt_item_id')
                        ->orderBy('created_at'),
            ])
            ->orderBy('id')
            ->get();

        foreach ($receivingRecords as $receivingRecord) {
            $rrNumber = $receivingRecord->grn_no
                ?: $receivingRecord->document_number
                ?: 'RR #' . $receivingRecord->getKey();

            foreach ($receivingRecord->audits as $audit) {
                $eventType = strtoupper(
                    (string) $audit->event_type
                );

                $fieldName = strtolower(
                    (string) $audit->field_name
                );

                $metadata = $audit->metadata ?? [];

                $action = strtolower(
                    (string) ($metadata['action'] ?? '')
                );

                /*
                 * RR Created
                 */
                if ($eventType === 'CREATE') {
                    $this->addEvent(
                        $events,
                        'RR',
                        'Receiving Record Created',
                        $rrNumber,
                        $audit->created_at,
                        'completed',
                        $rrNumber,
                    );

                    continue;
                }

                /*
                 * Header Draft Saved
                 *
                 * Ignore item-level SAVE events.
                 */
                if (
                    $eventType === 'SAVE'
                    && $fieldName === 'draft_items_saved'
                    && $action === 'draft_saved'
                ) {
                    $this->addEvent(
                        $events,
                        'RR',
                        'Receiving Record Draft Saved',
                        $rrNumber,
                        $audit->created_at,
                        'completed',
                        $rrNumber,
                    );

                    continue;
                }

                /*
                 * RR Submitted
                 *
                 * Only the header-level draft_submitted
                 * event represents the document submission.
                 */
                if (
                    $eventType === 'SUBMIT'
                    && $fieldName === 'draft_submitted'
                ) {
                    $this->addEvent(
                        $events,
                        'RR',
                        'Receiving Record Submitted',
                        $rrNumber . ' — ' . strtoupper(
                            (string) $audit->new_value
                        ),
                        $audit->created_at,
                        'completed',
                        $rrNumber,
                    );

                    continue;
                }

                /*
                 * RR Closed
                 *
                 * Only show when an actual header audit
                 * records rr_status changing to CLOSE.
                 */
                if (
                    $eventType === 'STATUS_CHANGE'
                    && $fieldName === 'rr_status'
                    && strtoupper(
                        (string) $audit->new_value
                    ) === 'CLOSE'
                ) {
                    $this->addEvent(
                        $events,
                        'RR',
                        'Receiving Record Closed',
                        $rrNumber,
                        $audit->created_at,
                        'completed',
                        $rrNumber,
                    );
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | CHRONOLOGICAL ORDER
        |--------------------------------------------------------------------------
        */

        return [
            'document_no' => $purchaseOrder->document_no,
            'events' => $events
                ->sortBy(
                    fn (array $event) =>
                        $event['date']?->timestamp ?? PHP_INT_MAX
                )
                ->values()
                ->all(),
            'has_events' => $events->isNotEmpty(),
        ];
    }

    /**
     * Add a timeline event.
     */
    private function addEvent(
        Collection $events,
        string $stage,
        string $title,
        string $description,
        mixed $date,
        string $status,
        ?string $reference = null,
    ): void {
        $events->push([
            'stage' => $stage,
            'title' => $title,
            'description' => $description,
            'date' => $date,
            'status' => $status,
            'reference' => $reference,
        ]);
    }
}
