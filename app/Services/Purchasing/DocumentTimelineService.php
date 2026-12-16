<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Models\ApprovalTransaction;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use Illuminate\Support\Collection;
use App\Models\PurchaseRequisition;
use App\Models\AssignmentMaterialRequisition;
use App\Models\DirectMarket;
use App\Models\AssignmentDirectMarket;

class DocumentTimelineService
{

    public function forPurchaseRequisition(
        PurchaseRequisition $purchaseRequisition
    ): array {
        $events = collect();

        /*
        |--------------------------------------------------------------------------
        | MATERIAL REQUISITION APPROVAL
        |--------------------------------------------------------------------------
        */

        $mrTransaction = ApprovalTransaction::query()
            ->where('document_type', 'MATERIAL_REQUISITION')
            ->where('document_id', $purchaseRequisition->getKey())
            ->latest('id')
            ->with([
                'steps' => fn ($query) => $query
                    ->where('status', 'APPROVED')
                    ->whereNotNull('acted_at')
                    ->orderByDesc('approval_level')
                    ->orderByDesc('acted_at'),
            ])
            ->first();

        $lastApprovedStep = $mrTransaction?->steps->first();

        if ($lastApprovedStep) {
            $this->addEvent(
                $events,
                'MR',
                'MR Approval Level ' . $lastApprovedStep->approval_level,
                $lastApprovedStep->acted_at,
                'completed',
                $purchaseRequisition->pr_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ALL AMR, PO AND RR DOCUMENTS
        |--------------------------------------------------------------------------
        */

        $amrs = $purchaseRequisition
            ->assignmentMaterialRequisitions()
            ->with('purchaseOrders')
            ->orderBy('id')
            ->get();

        $approvedPoNumbers = [];
        $approvedPoDate = null;

        $partialRrNumbers = [];
        $partialRrDate = null;

        $closedRrNumbers = [];
        $closedRrDate = null;

        foreach ($amrs as $amr) {

            /*
            |--------------------------------------------------------------------------
            | AMR
            |--------------------------------------------------------------------------
            */

            if ($amr->document_date) {
                $this->addEvent(
                    $events,
                    'AMR',
                    'AMR Document Created',
                    $amr->document_date,
                    'document',
                    $amr->document_no,
                );
            }

            foreach ($amr->purchaseOrders as $purchaseOrder) {

                /*
                |--------------------------------------------------------------------------
                | APPROVED PURCHASE ORDERS
                |--------------------------------------------------------------------------
                */

                if (
                    $purchaseOrder->approval_status
                    === PurchaseOrder::APPROVAL_APPROVED
                ) {
                    $approvedPoNumbers[] = $purchaseOrder->document_no;

                    $poDate = $purchaseOrder->generated_at
                        ?: $purchaseOrder->approved_at;

                    if (
                        $poDate
                        && (
                            $approvedPoDate === null
                            || $poDate->gt($approvedPoDate)
                        )
                    ) {
                        $approvedPoDate = $poDate;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | RECEIVING RECORDS
                |--------------------------------------------------------------------------
                */

                $receivingRecords = GoodsReceipt::query()
                    ->where(
                        'purchase_order_id',
                        $purchaseOrder->getKey()
                    )
                    ->with([
                        'audits' => fn ($query) => $query
                            ->whereNull('goods_receipt_item_id')
                            ->where('event_type', 'STATUS_CHANGE')
                            ->orderBy('created_at'),
                    ])
                    ->orderBy('id')
                    ->get();

                foreach ($receivingRecords as $receivingRecord) {

                    $rrNumber = $receivingRecord->grn_no
                        ?: $receivingRecord->document_number
                        ?: 'RR #' . $receivingRecord->getKey();

                    foreach ($receivingRecord->audits as $audit) {

                        if (! $audit->created_at) {
                            continue;
                        }

                        $fieldName = strtolower(
                            (string) $audit->field_name
                        );

                        $newValue = strtoupper(
                            (string) $audit->new_value
                        );

                        /*
                        |--------------------------------------------------------------------------
                        | RR PARTIAL RECEIVED
                        |--------------------------------------------------------------------------
                        */

                        if (
                            $fieldName === 'items_status'
                            && $newValue === 'PARTIAL RECEIVED'
                        ) {
                            $partialRrNumbers[] = $rrNumber;

                            if (
                                $partialRrDate === null
                                || $audit->created_at->gt($partialRrDate)
                            ) {
                                $partialRrDate = $audit->created_at;
                            }
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | RR CLOSE
                        |--------------------------------------------------------------------------
                        */

                        if (
                            $fieldName === 'rr_status'
                            && $newValue === 'CLOSE'
                        ) {
                            $closedRrNumbers[] = $rrNumber;

                            if (
                                $closedRrDate === null
                                || $audit->created_at->gt($closedRrDate)
                            ) {
                                $closedRrDate = $audit->created_at;
                            }
                        }
                    }
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PO GENERATE - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $approvedPoNumbers = array_values(
            array_unique(array_filter($approvedPoNumbers))
        );

        natcasesort($approvedPoNumbers);

        if ($approvedPoNumbers) {
            $this->addEvent(
                $events,
                'PO',
                'PO Generate',
                $approvedPoDate,
                'completed',
                implode("\n", $approvedPoNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RR PARTIAL RECEIVED - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $partialRrNumbers = array_values(
            array_unique($partialRrNumbers)
        );

        natcasesort($partialRrNumbers);

        if ($partialRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Partial Received',
                $partialRrDate,
                'completed',
                implode("\n", $partialRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RR CLOSE - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $closedRrNumbers = array_values(
            array_unique($closedRrNumbers)
        );

        natcasesort($closedRrNumbers);

        if ($closedRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Close',
                $closedRrDate,
                'completed',
                implode("\n", $closedRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | BUSINESS PROCESS ORDER
        |--------------------------------------------------------------------------
        */

        $stageOrder = [
            'MR' => 1,
            'AMR' => 2,
            'PO' => 3,
            'RR' => 4,
        ];

        $sortedEvents = $events
            ->sort(function (array $a, array $b) use ($stageOrder): int {
                $stageComparison =
                    ($stageOrder[$a['stage']] ?? 99)
                    <=>
                    ($stageOrder[$b['stage']] ?? 99);

                if ($stageComparison !== 0) {
                    return $stageComparison;
                }

                $dateA = $a['date']?->timestamp;
                $dateB = $b['date']?->timestamp;

                if ($dateA === null && $dateB !== null) {
                    return 1;
                }

                if ($dateA !== null && $dateB === null) {
                    return -1;
                }

                return ($dateA ?? 0) <=> ($dateB ?? 0);
            })
            ->values();

        return [
            'document_no' => $purchaseRequisition->pr_no,
            'events' => $sortedEvents->all(),
            'has_events' => $sortedEvents->isNotEmpty(),
        ];
    }


    public function forAssignmentMaterialRequisition(
        AssignmentMaterialRequisition $amr
    ): array {
        $events = collect();

        /*
        |--------------------------------------------------------------------------
        | MATERIAL REQUISITION APPROVAL
        |--------------------------------------------------------------------------
        */

        $purchaseRequisition = $amr->purchaseRequisition;

        if ($purchaseRequisition) {
            $mrTransaction = ApprovalTransaction::query()
                ->where('document_type', 'MATERIAL_REQUISITION')
                ->where('document_id', $purchaseRequisition->getKey())
                ->latest('id')
                ->with([
                    'steps' => fn ($query) => $query
                        ->where('status', 'APPROVED')
                        ->whereNotNull('acted_at')
                        ->orderByDesc('approval_level')
                        ->orderByDesc('acted_at'),
                ])
                ->first();

            $lastApprovedStep = $mrTransaction?->steps->first();

            if ($lastApprovedStep) {
                $this->addEvent(
                    $events,
                    'MR',
                    'MR Approval Level ' . $lastApprovedStep->approval_level,
                    $lastApprovedStep->acted_at,
                    'completed',
                    $purchaseRequisition->pr_no,
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | AMR DOCUMENT CREATED
        |--------------------------------------------------------------------------
        */

        if ($amr->document_date) {
            $this->addEvent(
                $events,
                'AMR',
                'AMR Document Created',
                $amr->document_date,
                'document',
                $amr->document_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ALL PO AND RR DOCUMENTS BELONGING TO THIS AMR
        |--------------------------------------------------------------------------
        */

        $purchaseOrders = $amr->purchaseOrders()
            ->orderBy('id')
            ->get();

        $approvedPoNumbers = [];
        $approvedPoDate = null;

        $partialRrNumbers = [];
        $partialRrDate = null;

        $closedRrNumbers = [];
        $closedRrDate = null;

        foreach ($purchaseOrders as $purchaseOrder) {

            /*
            |--------------------------------------------------------------------------
            | APPROVED PURCHASE ORDERS
            |--------------------------------------------------------------------------
            */

            if (
                $purchaseOrder->approval_status
                === PurchaseOrder::APPROVAL_APPROVED
            ) {
                if ($purchaseOrder->document_no) {
                    $approvedPoNumbers[] = $purchaseOrder->document_no;
                }

                $poDate = $purchaseOrder->generated_at
                    ?: $purchaseOrder->approved_at;

                if (
                    $poDate
                    && (
                        $approvedPoDate === null
                        || $poDate->gt($approvedPoDate)
                    )
                ) {
                    $approvedPoDate = $poDate;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | RECEIVING RECORDS
            |--------------------------------------------------------------------------
            */

            $receivingRecords = GoodsReceipt::query()
                ->where(
                    'purchase_order_id',
                    $purchaseOrder->getKey()
                )
                ->with([
                    'audits' => fn ($query) => $query
                        ->whereNull('goods_receipt_item_id')
                        ->where('event_type', 'STATUS_CHANGE')
                        ->orderBy('created_at'),
                ])
                ->orderBy('id')
                ->get();

            foreach ($receivingRecords as $receivingRecord) {

                $rrNumber = $receivingRecord->grn_no
                    ?: $receivingRecord->document_number
                    ?: 'RR #' . $receivingRecord->getKey();

                foreach ($receivingRecord->audits as $audit) {

                    if (! $audit->created_at) {
                        continue;
                    }

                    $fieldName = strtolower(
                        (string) $audit->field_name
                    );

                    $newValue = strtoupper(
                        (string) $audit->new_value
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | RR PARTIAL RECEIVED
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $fieldName === 'items_status'
                        && $newValue === 'PARTIAL RECEIVED'
                    ) {
                        $partialRrNumbers[] = $rrNumber;

                        if (
                            $partialRrDate === null
                            || $audit->created_at->gt($partialRrDate)
                        ) {
                            $partialRrDate = $audit->created_at;
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | RR CLOSE
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $fieldName === 'rr_status'
                        && $newValue === 'CLOSE'
                    ) {
                        $closedRrNumbers[] = $rrNumber;

                        if (
                            $closedRrDate === null
                            || $audit->created_at->gt($closedRrDate)
                        ) {
                            $closedRrDate = $audit->created_at;
                        }
                    }
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PO GENERATE - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $approvedPoNumbers = array_values(
            array_unique(array_filter($approvedPoNumbers))
        );

        natcasesort($approvedPoNumbers);

        if ($approvedPoNumbers) {
            $this->addEvent(
                $events,
                'PO',
                'PO Generate',
                $approvedPoDate,
                'completed',
                implode("\n", $approvedPoNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RR PARTIAL RECEIVED - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $partialRrNumbers = array_values(
            array_unique($partialRrNumbers)
        );

        natcasesort($partialRrNumbers);

        if ($partialRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Partial Received',
                $partialRrDate,
                'completed',
                implode("\n", $partialRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RR CLOSE - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $closedRrNumbers = array_values(
            array_unique($closedRrNumbers)
        );

        natcasesort($closedRrNumbers);

        if ($closedRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Close',
                $closedRrDate,
                'completed',
                implode("\n", $closedRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | BUSINESS PROCESS ORDER
        |--------------------------------------------------------------------------
        */

        $stageOrder = [
            'MR' => 1,
            'AMR' => 2,
            'PO' => 3,
            'RR' => 4,
        ];

        $sortedEvents = $events
            ->sort(function (array $a, array $b) use ($stageOrder): int {
                $stageComparison =
                    ($stageOrder[$a['stage']] ?? 99)
                    <=>
                    ($stageOrder[$b['stage']] ?? 99);

                if ($stageComparison !== 0) {
                    return $stageComparison;
                }

                $dateA = $a['date']?->timestamp;
                $dateB = $b['date']?->timestamp;

                if ($dateA === null && $dateB !== null) {
                    return 1;
                }

                if ($dateA !== null && $dateB === null) {
                    return -1;
                }

                return ($dateA ?? 0) <=> ($dateB ?? 0);
            })
            ->values();

        return [
            'document_no' => $amr->document_no,
            'events' => $sortedEvents->all(),
            'has_events' => $sortedEvents->isNotEmpty(),
        ];
    }


    public function forAssignmentDirectMarket(
        AssignmentDirectMarket $assignment
    ): array {
        $events = collect();

        $assignment->loadMissing('directMarket');

        $directMarket = $assignment->directMarket;

        /*
        |--------------------------------------------------------------------------
        | APPROVAL TRANSACTION
        |--------------------------------------------------------------------------
        */

        $admTransaction = ApprovalTransaction::query()
            ->where('document_type', 'ASSIGNMENT_DIRECT_MARKET')
            ->where('document_id', $assignment->getKey())
            ->latest('id')
            ->with([
                'steps' => fn ($query) => $query
                    ->where('status', 'APPROVED')
                    ->whereNotNull('acted_at')
                    ->whereIn('approval_level', [1, 2])
                    ->orderBy('approval_level'),
            ])
            ->first();

        /*
        |--------------------------------------------------------------------------
        | DM APPROVAL LEVEL 1
        |--------------------------------------------------------------------------
        |
        | Prefer inherited Level 1 snapshot from ADM transaction.
        | Fallback to original DM transaction when necessary.
        |
        */

        $approvedLevelOne = $admTransaction?->steps
            ->firstWhere('approval_level', 1);

        if (! $approvedLevelOne && $directMarket) {
            $dmTransaction = ApprovalTransaction::query()
                ->where('document_type', 'DIRECT_MARKET')
                ->where('document_id', $directMarket->getKey())
                ->latest('id')
                ->with([
                    'steps' => fn ($query) => $query
                        ->where('approval_level', 1)
                        ->where('status', 'APPROVED')
                        ->whereNotNull('acted_at')
                        ->orderByDesc('acted_at'),
                ])
                ->first();

            $approvedLevelOne = $dmTransaction?->steps->first();
        }

        if ($approvedLevelOne) {
            $this->addEvent(
                $events,
                'DM',
                'DM Approval Level 1',
                $approvedLevelOne->acted_at,
                'completed',
                $directMarket?->dm_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ADM DOCUMENT CREATED
        |--------------------------------------------------------------------------
        */

        if ($assignment->document_date) {
            $this->addEvent(
                $events,
                'ADM',
                'ADM Document Created',
                $assignment->document_date,
                'document',
                $assignment->document_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ADM APPROVAL LEVEL 2
        |--------------------------------------------------------------------------
        */

        $approvedLevelTwo = $admTransaction?->steps
            ->firstWhere('approval_level', 2);

        if ($approvedLevelTwo) {
            $this->addEvent(
                $events,
                'ADM',
                'ADM Approval Level 2',
                $approvedLevelTwo->acted_at,
                'completed',
                $assignment->document_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RECEIVING RECORDS BELONGING TO THIS ADM ONLY
        |--------------------------------------------------------------------------
        */

        $partialRrNumbers = [];
        $partialRrDate = null;

        $closedRrNumbers = [];
        $closedRrDate = null;

        $receivingRecords = GoodsReceipt::query()
            ->where(
                'assignment_direct_market_id',
                $assignment->getKey()
            )
            ->with([
                'audits' => fn ($query) => $query
                    ->whereNull('goods_receipt_item_id')
                    ->where('event_type', 'STATUS_CHANGE')
                    ->orderBy('created_at'),
            ])
            ->orderBy('id')
            ->get();

        foreach ($receivingRecords as $receivingRecord) {
            $rrNumber = $receivingRecord->grn_no
                ?: $receivingRecord->document_number
                ?: 'RR #' . $receivingRecord->getKey();

            foreach ($receivingRecord->audits as $audit) {
                if (! $audit->created_at) {
                    continue;
                }

                $fieldName = strtolower(
                    (string) $audit->field_name
                );

                $newValue = strtoupper(
                    (string) $audit->new_value
                );

                if (
                    $fieldName === 'items_status'
                    && $newValue === 'PARTIAL RECEIVED'
                ) {
                    $partialRrNumbers[] = $rrNumber;

                    if (
                        $partialRrDate === null
                        || $audit->created_at->gt($partialRrDate)
                    ) {
                        $partialRrDate = $audit->created_at;
                    }
                }

                if (
                    $fieldName === 'rr_status'
                    && $newValue === 'CLOSE'
                ) {
                    $closedRrNumbers[] = $rrNumber;

                    if (
                        $closedRrDate === null
                        || $audit->created_at->gt($closedRrDate)
                    ) {
                        $closedRrDate = $audit->created_at;
                    }
                }
            }
        }

        $partialRrNumbers = array_values(
            array_unique($partialRrNumbers)
        );

        natcasesort($partialRrNumbers);

        if ($partialRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Partial Received',
                $partialRrDate,
                'completed',
                implode("\n", $partialRrNumbers),
            );
        }

        $closedRrNumbers = array_values(
            array_unique($closedRrNumbers)
        );

        natcasesort($closedRrNumbers);

        if ($closedRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Close',
                $closedRrDate,
                'completed',
                implode("\n", $closedRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | SORT TIMELINE EVENTS
        |--------------------------------------------------------------------------
        */

        $stageOrder = [
            'DM' => 1,
            'ADM' => 2,
            'RR' => 3,
        ];

        $sortedEvents = $events
            ->sort(function (array $a, array $b) use ($stageOrder): int {
                $stageComparison =
                    ($stageOrder[$a['stage']] ?? 99)
                    <=>
                    ($stageOrder[$b['stage']] ?? 99);

                if ($stageComparison !== 0) {
                    return $stageComparison;
                }

                $dateA = $a['date']?->timestamp;
                $dateB = $b['date']?->timestamp;

                if ($dateA === null && $dateB !== null) {
                    return 1;
                }

                if ($dateA !== null && $dateB === null) {
                    return -1;
                }

                return ($dateA ?? 0) <=> ($dateB ?? 0);
            })
            ->values();

        return [
            'document_no' => $assignment->document_no,
            'events' => $sortedEvents->all(),
            'has_events' => $sortedEvents->isNotEmpty(),
        ];
    }

    public function forDirectMarket(
        DirectMarket $directMarket
    ): array {
        $events = collect();

        /*
        |--------------------------------------------------------------------------
        | ASSIGNMENT DIRECT MARKET RECORDS
        |--------------------------------------------------------------------------
        */

        $assignments = AssignmentDirectMarket::query()
            ->where('direct_market_id', $directMarket->getKey())
            ->orderBy('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | DM APPROVAL LEVEL 1
        |--------------------------------------------------------------------------
        |
        | ADM transaction contains the inherited Level 1 snapshot.
        | If no ADM transaction exists, use the original DM transaction.
        |
        */

        $latestAssignment = $assignments->last();

        $approvalTransaction = null;

        if ($latestAssignment) {
            $approvalTransaction = ApprovalTransaction::query()
                ->where('document_type', 'ASSIGNMENT_DIRECT_MARKET')
                ->where('document_id', $latestAssignment->getKey())
                ->latest('id')
                ->with([
                    'steps' => fn ($query) => $query
                        ->where('approval_level', 1)
                        ->where('status', 'APPROVED')
                        ->whereNotNull('acted_at')
                        ->orderByDesc('acted_at'),
                ])
                ->first();
        }

        if (! $approvalTransaction) {
            $approvalTransaction = ApprovalTransaction::query()
                ->where('document_type', 'DIRECT_MARKET')
                ->where('document_id', $directMarket->getKey())
                ->latest('id')
                ->with([
                    'steps' => fn ($query) => $query
                        ->where('approval_level', 1)
                        ->where('status', 'APPROVED')
                        ->whereNotNull('acted_at')
                        ->orderByDesc('acted_at'),
                ])
                ->first();
        }

        $approvedLevelOne = $approvalTransaction?->steps->first();

        if ($approvedLevelOne) {
            $this->addEvent(
                $events,
                'DM',
                'DM Approval Level 1',
                $approvedLevelOne->acted_at,
                'completed',
                $directMarket->dm_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ADM DOCUMENT CREATED
        |--------------------------------------------------------------------------
        */

        $admNumbers = [];
        $admDates = [];

        /*
        |--------------------------------------------------------------------------
        | ADM APPROVAL LEVEL 2
        |--------------------------------------------------------------------------
        */

        $approvedAdmNumbers = [];
        $approvedAdmDate = null;

        foreach ($assignments as $assignment) {
            if ($assignment->document_no && $assignment->document_date) {
                $admNumbers[] = $assignment->document_no;
                $admDates[] = $assignment->document_date;
            }

            $admTransaction = ApprovalTransaction::query()
                ->where('document_type', 'ASSIGNMENT_DIRECT_MARKET')
                ->where('document_id', $assignment->getKey())
                ->latest('id')
                ->with([
                    'steps' => fn ($query) => $query
                        ->where('approval_level', 2)
                        ->where('status', 'APPROVED')
                        ->whereNotNull('acted_at')
                        ->orderByDesc('acted_at'),
                ])
                ->first();

            $approvedLevelTwo = $admTransaction?->steps->first();

            if ($approvedLevelTwo && $assignment->document_no) {
                $approvedAdmNumbers[] = $assignment->document_no;

                if (
                    $approvedAdmDate === null
                    || $approvedLevelTwo->acted_at->gt($approvedAdmDate)
                ) {
                    $approvedAdmDate = $approvedLevelTwo->acted_at;
                }
            }
        }

        $admNumbers = array_values(array_unique($admNumbers));
        natcasesort($admNumbers);

        if ($admNumbers) {
            $latestAdmDate = collect($admDates)
                ->sortByDesc(fn ($date) => $date->timestamp)
                ->first();

            $this->addEvent(
                $events,
                'ADM',
                'ADM Document Created',
                $latestAdmDate,
                'document',
                implode("\n", $admNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ADM APPROVAL LEVEL 2 - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $approvedAdmNumbers = array_values(
            array_unique($approvedAdmNumbers)
        );

        natcasesort($approvedAdmNumbers);

        if ($approvedAdmNumbers) {
            $this->addEvent(
                $events,
                'ADM',
                'ADM Approval Level 2',
                $approvedAdmDate,
                'completed',
                implode("\n", $approvedAdmNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RECEIVING RECORDS
        |--------------------------------------------------------------------------
        */

        $partialRrNumbers = [];
        $partialRrDate = null;

        $closedRrNumbers = [];
        $closedRrDate = null;

        $assignmentIds = $assignments
            ->pluck('id')
            ->all();

        if ($assignmentIds) {
            $receivingRecords = GoodsReceipt::query()
                ->whereIn('assignment_direct_market_id', $assignmentIds)
                ->with([
                    'audits' => fn ($query) => $query
                        ->whereNull('goods_receipt_item_id')
                        ->where('event_type', 'STATUS_CHANGE')
                        ->orderBy('created_at'),
                ])
                ->orderBy('id')
                ->get();

            foreach ($receivingRecords as $receivingRecord) {
                $rrNumber = $receivingRecord->grn_no
                    ?: $receivingRecord->document_number
                    ?: 'RR #' . $receivingRecord->getKey();

                foreach ($receivingRecord->audits as $audit) {
                    if (! $audit->created_at) {
                        continue;
                    }

                    $fieldName = strtolower(
                        (string) $audit->field_name
                    );

                    $newValue = strtoupper(
                        (string) $audit->new_value
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | RR PARTIAL RECEIVED
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $fieldName === 'items_status'
                        && $newValue === 'PARTIAL RECEIVED'
                    ) {
                        $partialRrNumbers[] = $rrNumber;

                        if (
                            $partialRrDate === null
                            || $audit->created_at->gt($partialRrDate)
                        ) {
                            $partialRrDate = $audit->created_at;
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | RR CLOSE
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $fieldName === 'rr_status'
                        && $newValue === 'CLOSE'
                    ) {
                        $closedRrNumbers[] = $rrNumber;

                        if (
                            $closedRrDate === null
                            || $audit->created_at->gt($closedRrDate)
                        ) {
                            $closedRrDate = $audit->created_at;
                        }
                    }
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | RR PARTIAL RECEIVED - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $partialRrNumbers = array_values(
            array_unique($partialRrNumbers)
        );

        natcasesort($partialRrNumbers);

        if ($partialRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Partial Received',
                $partialRrDate,
                'completed',
                implode("\n", $partialRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RR CLOSE - ONE AGGREGATED EVENT
        |--------------------------------------------------------------------------
        */

        $closedRrNumbers = array_values(
            array_unique($closedRrNumbers)
        );

        natcasesort($closedRrNumbers);

        if ($closedRrNumbers) {
            $this->addEvent(
                $events,
                'RR',
                'RR Close',
                $closedRrDate,
                'completed',
                implode("\n", $closedRrNumbers),
            );
        }

        /*
        |--------------------------------------------------------------------------
        | BUSINESS PROCESS ORDER
        |--------------------------------------------------------------------------
        */

        $stageOrder = [
            'DM' => 1,
            'ADM' => 2,
            'RR' => 3,
        ];

        $sortedEvents = $events
            ->sort(function (array $a, array $b) use ($stageOrder): int {
                $stageComparison =
                    ($stageOrder[$a['stage']] ?? 99)
                    <=>
                    ($stageOrder[$b['stage']] ?? 99);

                if ($stageComparison !== 0) {
                    return $stageComparison;
                }

                $dateA = $a['date']?->timestamp;
                $dateB = $b['date']?->timestamp;

                if ($dateA === null && $dateB !== null) {
                    return 1;
                }

                if ($dateA !== null && $dateB === null) {
                    return -1;
                }

                return ($dateA ?? 0) <=> ($dateB ?? 0);
            })
            ->values();

        return [
            'document_no' => $directMarket->dm_no,
            'events' => $sortedEvents->all(),
            'has_events' => $sortedEvents->isNotEmpty(),
        ];
    }

    public function forPurchaseOrder(
        PurchaseOrder $purchaseOrder
    ): array {
        $events = collect();

        /*
        |--------------------------------------------------------------------------
        | MATERIAL REQUISITION APPROVAL
        |--------------------------------------------------------------------------
        */

        $amr = $purchaseOrder->assignmentMaterialRequisition;

        if ($amr && $amr->purchase_requisition_id) {
            $mr = PurchaseRequisition::query()
                ->find($amr->purchase_requisition_id);

            $mrTransaction = ApprovalTransaction::query()
                ->where('document_type', 'MATERIAL_REQUISITION')
                ->where('document_id', $amr->purchase_requisition_id)
                ->latest('id')
                ->with([
                    'steps' => fn ($query) => $query
                        ->where('status', 'APPROVED')
                        ->whereNotNull('acted_at')
                        ->orderByDesc('approval_level')
                        ->orderByDesc('acted_at'),
                ])
                ->first();

            $lastApprovedStep = $mrTransaction?->steps->first();

            if ($mr && $lastApprovedStep) {
                $this->addEvent(
                    $events,
                    'MR',
                    'MR Approval Level ' . $lastApprovedStep->approval_level,
                    $lastApprovedStep->acted_at,
                    'completed',
                    $mr->pr_no,
                );
            }
        }        

        /*
        |--------------------------------------------------------------------------
        | AMR
        |--------------------------------------------------------------------------
        */

        $amr = $purchaseOrder->assignmentMaterialRequisition;

        if ($amr && $amr->document_date) {
            $this->addEvent(
                $events,
                'AMR',
                'AMR Document Created',
                $amr->document_date,
                'document',
                $amr->document_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PURCHASE ORDER
        |--------------------------------------------------------------------------
        */

        if ($purchaseOrder->generated_at) {
            $this->addEvent(
                $events,
                'PO',
                'PO Generate',
                $purchaseOrder->generated_at,
                'completed',
                $purchaseOrder->document_no,
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RECEIVING RECORDS - AGGREGATED PER PO
        |--------------------------------------------------------------------------
        */

        $receivingRecords = GoodsReceipt::query()
            ->where('purchase_order_id', $purchaseOrder->getKey())
            ->with([
                'audits' => fn ($query) =>
                    $query
                        ->whereNull('goods_receipt_item_id')
                        ->where('event_type', 'STATUS_CHANGE')
                        ->orderBy('created_at'),
            ])
            ->orderBy('id')
            ->get();

        $partialReceivedAt = null;
        $partialRrNumbers = [];
        $closedAt = null;
        $allRrNumbers = [];

        foreach ($receivingRecords as $receivingRecord) {
            $rrNumber = $receivingRecord->grn_no
                ?: $receivingRecord->document_number
                ?: 'RR #' . $receivingRecord->getKey();

            $allRrNumbers[] = $rrNumber;

            foreach ($receivingRecord->audits as $audit) {
                if (! $audit->created_at) {
                    continue;
                }

                $fieldName = strtolower((string) $audit->field_name);
                $newValue = strtoupper((string) $audit->new_value);

                if (
                    $fieldName === 'items_status'
                    && $newValue === 'PARTIAL RECEIVED'
                ) {
                    $partialRrNumbers[] = $rrNumber;

                    if (
                        $partialReceivedAt === null
                        || $audit->created_at->lt($partialReceivedAt)
                    ) {
                        $partialReceivedAt = $audit->created_at;
                    }
                }

                if (
                    $fieldName === 'rr_status'
                    && $newValue === 'CLOSE'
                ) {
                    if (
                        $closedAt === null
                        || $audit->created_at->gt($closedAt)
                    ) {
                        $closedAt = $audit->created_at;
                    }
                }
            }
        }

        $allRrNumbers = array_values(array_unique($allRrNumbers));
        $partialRrNumbers = array_values(array_unique($partialRrNumbers));

        if ($partialReceivedAt) {
            $this->addEvent(
                $events,
                'RR',
                'RR Partial Received',
                $partialReceivedAt,
                'completed',
                implode(', ', $partialRrNumbers),
            );
        }

        if ($closedAt) {
            $this->addEvent(
                $events,
                'RR',
                'RR Close',
                $closedAt,
                'completed',
                implode(', ', $allRrNumbers),
            );
        } else {
            $this->addEvent(
                $events,
                'RR',
                'RR Close',
                null,
                'pending',
                $allRrNumbers
                    ? implode(', ', $allRrNumbers)
                    : 'Awaiting Receiving Record',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | BUSINESS PROCESS ORDER
        |--------------------------------------------------------------------------
        */

        $stageOrder = [
            'MR' => 1,
            'AMR' => 2,
            'PO' => 3,
            'RR' => 4,
        ];

        $sortedEvents = $events
            ->sort(function (array $a, array $b) use ($stageOrder): int {
                $stageComparison =
                    ($stageOrder[$a['stage']] ?? 99)
                    <=>
                    ($stageOrder[$b['stage']] ?? 99);

                if ($stageComparison !== 0) {
                    return $stageComparison;
                }

                $dateA = $a['date']?->timestamp;
                $dateB = $b['date']?->timestamp;

                if ($dateA === null && $dateB !== null) {
                    return 1;
                }

                if ($dateA !== null && $dateB === null) {
                    return -1;
                }

                return ($dateA ?? 0) <=> ($dateB ?? 0);
            })
            ->values();

        return [
            'document_no' => $purchaseOrder->document_no,
            'events' => $sortedEvents->all(),
            'has_events' => $sortedEvents->isNotEmpty(),
        ];
    }

    private function addEvent(
        Collection $events,
        string $stage,
        string $title,
        mixed $date,
        string $status,
        ?string $reference = null,
    ): void {
        $events->push([
            'stage' => $stage,
            'title' => $title,
            'description' => null,
            'date' => $date,
            'status' => $status,
            'reference' => $reference,
        ]);
    }
}
