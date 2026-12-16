<?php

declare(strict_types=1);

namespace App\Filament\Resources\GeneratePurchaseOrderResource\Schemas;

use App\Models\AssignmentMaterialRequisition;
use App\Models\ApprovalTransaction;
use App\Services\Purchasing\GeneratePurchaseOrderEligibilityService;

use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class GeneratePurchaseOrderForm
{
    public static function configure(
        Schema $schema
    ): Schema {

        return $schema
            ->columns(1)

            ->components([

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT INFORMATION
                |--------------------------------------------------------------------------
                */


                Section::make(
                    'Purchase Order Generation'
                )
                    ->description(
                        'Review the Assignment Material Requisition, approval workflow, supplier assignment, and eligibility before generating the Purchase Order.'
                    )
                    ->extraAttributes([
                        'class' => 'nexus-po-generation-section',
                    ])                    
                    ->schema([

                        Grid::make([
                            'default' => 1,
                            'md' => 2,
                            '2xl' => 5,
                        ])
                            ->schema([

                                Placeholder::make('amr_number')
                                    ->label('AMR No.')
                                    ->content(
                                        fn (
                                            ?AssignmentMaterialRequisition $record
                                        ): HtmlString =>
                                            self::renderInfoBox(
                                                $record?->document_no
                                            )
                                    )
                                    ->columnSpan(1),

                                Placeholder::make('mr_number')
                                    ->label('MR No.')
                                    ->content(
                                        fn (
                                            ?AssignmentMaterialRequisition $record
                                        ): HtmlString =>
                                            self::renderInfoBox(
                                                $record?->purchaseRequisition?->pr_no
                                            )
                                    )
                                    ->columnSpan(1),

                                Placeholder::make('mr_status')
                                    ->label('MR Status')
                                    ->content(
                                        fn (
                                            ?AssignmentMaterialRequisition $record
                                        ): HtmlString =>
                                            self::renderInfoBox(
                                                $record?->purchaseRequisition?->status
                                            )
                                    )
                                    ->columnSpan(1),

                                Placeholder::make('amr_status')
                                    ->label('AMR Status')
                                    ->content(
                                        fn (
                                            ?AssignmentMaterialRequisition $record
                                        ): HtmlString =>
                                            self::renderInfoBox(
                                                $record?->status
                                            )
                                    )
                                    ->columnSpan(1),

                                Placeholder::make('amr_remarks')
                                    ->label('Remark')
                                    ->content(
                                        fn (
                                            ?AssignmentMaterialRequisition $record
                                        ): HtmlString =>
                                            self::renderInfoBox(
                                                $record?->remarks
                                            )
                                    )
                                    ->columnSpan(1),

                            ]),

                    ])
                    ->collapsible(),


                /*
                |--------------------------------------------------------------------------
                | APPROVAL WORKFLOW
                |--------------------------------------------------------------------------
                */

                Placeholder::make('approval_timeline')
                    ->hiddenLabel()
                    ->content(
                        fn (
                            ?AssignmentMaterialRequisition $record
                        ): HtmlString =>
                            self::renderApprovalTimeline(
                                $record
                            )
                    ),


                /*
                |--------------------------------------------------------------------------
                | SUPPORTING DOCUMENT
                |--------------------------------------------------------------------------
                */

                Placeholder::make('supporting_documents')
                    ->hiddenLabel()
                    ->content(
                        fn (
                            ?AssignmentMaterialRequisition $record
                        ): HtmlString => self::renderSupportingDocuments(
                            $record
                        )
                    ),

                /*
                |--------------------------------------------------------------------------
                | ASSIGMENT ITEMS
                |--------------------------------------------------------------------------
                */


                Placeholder::make('assignment_items')
                    ->hiddenLabel()
                    ->content(
                        fn (
                            ?AssignmentMaterialRequisition $record
                        ): HtmlString => self::renderItems(
                            $record
                        )
                    ),

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Approval Transaction
    |--------------------------------------------------------------------------
    */

    protected static function getApprovalTransaction(
        ?AssignmentMaterialRequisition $record
    ): ?ApprovalTransaction {

        if (! $record) {
            return null;
        }

        return ApprovalTransaction::query()
            ->with([
                'approvalMaster.steps.role',
                'steps',
            ])
            ->where(
                'document_type',
                'MATERIAL_REQUISITION'
            )
            ->where(
                'document_id',
                $record->purchase_requisition_id
            )
            ->latest('id')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Approval Timeline
    |--------------------------------------------------------------------------
    */

    protected static function renderApprovalTimeline(
        ?AssignmentMaterialRequisition $record
    ): HtmlString {
        $transaction = self::getApprovalTransaction($record);

        if (! $transaction) {
            return new HtmlString(
                '<div class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">No approval transaction found.</div>'
            );
        }

        $masterSteps = $transaction->approvalMaster?->steps?->sortBy('approval_level') ?? collect();
        $transactionSteps = $transaction->steps->keyBy('approval_level');
        $rows = '';

        foreach ($masterSteps as $masterStep) {
            $level = (int) $masterStep->approval_level;
            $step = $transactionSteps->get($level);

            if ($step) {
                $status = strtoupper((string) $step->status);
                $roleName = $step->role_name ?? $masterStep->role?->name ?? 'Unknown';
                $statusClass = self::approvalStatusClass($status);
                $actedAt = $step->acted_at
                    ? \App\Support\Timezone\UserTimezone::format($step->acted_at, 'd M Y H:i')
                    : '-';
                $approvedBy = $step->approved_by
                    ? optional(\App\Models\User::find($step->approved_by))->name
                    : '-';

                $rows .= '
                    <div class="gpo-approval-step">
                        <div class="gpo-approval-level">
                            <span class="gpo-approval-dot '.$statusClass['dot'].'"></span>
                            <span class="gpo-approval-level-text">Level '.$level.'</span>
                        </div>
                        <div class="gpo-approval-content">
                            <div class="gpo-approval-top">
                                <div class="gpo-approval-role">'.e($roleName).'</div>
                                <span class="gpo-approval-badge '.$statusClass['badge'].'">'.e($status).'</span>
                            </div>
                            <div class="gpo-approval-meta">
                                <div><span>Approved By</span><strong>'.e($approvedBy ?: '-').'</strong></div>
                                <div><span>Acted At</span><strong>'.e($actedAt).'</strong></div>
                                <div><span>Remarks</span><strong>'.e($step->remarks ?? '-').'</strong></div>
                            </div>
                        </div>
                    </div>
                ';
            } else {
                $roleName = $masterStep->role?->name ?? 'Unknown';
                $rows .= '
                    <div class="gpo-approval-step gpo-approval-step-pending">
                        <div class="gpo-approval-level">
                            <span class="gpo-approval-dot bg-gray-300"></span>
                            <span class="gpo-approval-level-text">Level '.$level.'</span>
                        </div>
                        <div class="gpo-approval-content">
                            <div class="gpo-approval-top">
                                <div class="gpo-approval-role">'.e($roleName).'</div>
                                <span class="gpo-approval-badge bg-gray-100 text-gray-600">NOT ACTIVATED</span>
                            </div>
                            <div class="gpo-approval-meta gpo-approval-note">
                                This approval level will be activated by the AMR submission workflow.
                            </div>
                        </div>
                    </div>
                ';
            }
        }

        $transactionStatus = strtoupper((string) $transaction->status);

        return new HtmlString(
            '
            <style>
                .gpo-approval-card{border:1px solid #DCE3ED;border-radius:12px;overflow:hidden;background:#fff}
                .gpo-approval-titlebar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 16px;background:linear-gradient(105deg,#102B55 0%,#173F7C 58%,#302F91 100%);color:#fff}
                .gpo-approval-title{font-size:13px;font-weight:800;letter-spacing:.02em}
                .gpo-approval-docno{font-size:11px;color:#DBEAFE;margin-top:3px}
                .gpo-approval-transaction-status{border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.12);border-radius:999px;padding:5px 10px;font-size:10px;font-weight:800;white-space:nowrap}
                .gpo-approval-body{padding:4px 16px}
                .gpo-approval-step{display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #E8EDF4}
                .gpo-approval-step:last-child{border-bottom:0}
                .gpo-approval-level{width:94px;flex:0 0 94px;display:flex;align-items:flex-start;gap:8px;padding-top:3px}
                .gpo-approval-dot{width:9px;height:9px;border-radius:50%;display:inline-block;margin-top:3px;flex:0 0 9px}
                .gpo-approval-level-text{font-size:11px;font-weight:800;color:#17366F;white-space:nowrap}
                .gpo-approval-content{flex:1;min-width:0}
                .gpo-approval-top{display:flex;align-items:center;justify-content:space-between;gap:12px}
                .gpo-approval-role{font-size:12px;font-weight:700;color:#263449}
                .gpo-approval-badge{border-radius:999px;padding:4px 9px;font-size:9px;font-weight:800;white-space:nowrap}
                .gpo-approval-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px 18px;margin-top:9px}
                .gpo-approval-meta div{min-width:0}
                .gpo-approval-meta span{display:block;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#8491A3;margin-bottom:3px}
                .gpo-approval-meta strong{display:block;font-size:11px;font-weight:600;color:#455468;overflow-wrap:anywhere}
                .gpo-approval-note{font-size:11px;color:#7B8798}
                @media(max-width:700px){.gpo-approval-step{gap:9px}.gpo-approval-level{width:76px;flex-basis:76px}.gpo-approval-meta{grid-template-columns:1fr}.gpo-approval-top{align-items:flex-start;flex-wrap:wrap}}
            </style>
            <div class="gpo-approval-card">
                <div class="gpo-approval-titlebar">
                    <div>
                        <div class="gpo-approval-title">APPROVAL TRANSACTION</div>
                        <div class="gpo-approval-docno">'.e($transaction->document_no ?? '-').'</div>
                    </div>
                    <span class="gpo-approval-transaction-status">'.e($transactionStatus).'</span>
                </div>
                <div class="gpo-approval-body">'.$rows.'</div>
            </div>
            '
        );
    }

    protected static function resolveSupplierName(
        ?AssignmentMaterialRequisition $record
    ): string {

        if (! $record) {
            return '-';
        }

    $suppliers = $record
        ->items
        ->loadMissing('supplier')
        ->pluck('supplier.supplier_name')
        ->filter()
        ->unique()
        ->values();

        if ($suppliers->count() === 1) {
            return (string) $suppliers->first();
        }

        if ($suppliers->count() > 1) {
            return $suppliers->implode(', ');
        }

        return '-';
    }


    /*
    |--------------------------------------------------------------------------
    | Assignment Items
    |--------------------------------------------------------------------------
    */

    protected static function renderItems(
        ?AssignmentMaterialRequisition $record
    ): HtmlString {

        if (! $record) {
            return new HtmlString(
                '<div class="text-sm text-gray-500">
                    No assignment found.
                </div>'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Load Assignment Items
        |--------------------------------------------------------------------------
        | Follow the same relationships used by AssignmentItemsGrid.
        */

        $items = $record->items()
            ->with([
                'purchaseRequisitionItem.item',
                'purchaseRequisitionItem.uom',
                'purchaseRequisitionItem.allocationJournal',
                'supplier',
                'tax',
            ])
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return new HtmlString(
                '<div class="rounded-lg border border-dashed
                    border-gray-300 px-4 py-6 text-center
                    text-sm text-gray-500 dark:border-gray-700">
                    No assignment items found.
                </div>'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Summary Calculations
        |--------------------------------------------------------------------------
        | Use existing Assignment values.
        | No financial recalculation.
        */

        $totalLines = $items->count();

        $totalRequestedQty = (float) $items->sum(
            fn ($item) => (float) (
                $item->purchaseRequisitionItem?->quantity ?? 0
            )
        );

        $totalAssignedQty = (float) $items->sum('assigned_qty');

        $totalAmount = (float) $items->sum(
            fn ($item) => (float) $item->grand_total
        );

        /*
        |--------------------------------------------------------------------------
        | Table Rows
        |--------------------------------------------------------------------------
        */

        $rows = '';

        foreach ($items as $index => $item) {

            $purchaseItem = $item->purchaseRequisitionItem;

            $itemCode = $purchaseItem?->item?->item_code ?? '-';

            $itemName = $purchaseItem?->item?->item_name ?? '-';

            $description = $purchaseItem?->remarks ?? '-';

            $uom = $purchaseItem?->uom?->uom_name ?? '-';

            $journal = $purchaseItem?->allocationJournal?->display_name ?? '-';

            $requestedQty = number_format(
                (float) ($purchaseItem?->quantity ?? 0),
                2
            );

            $assignedQty = number_format(
                (float) $item->assigned_qty,
                2
            );

            $supplierName = $item->supplier?->supplier_name ?? '-';

            $unitPrice = number_format(
                (float) $item->unit_price,
                2
            );

            $discountPercent = number_format(
                (float) $item->discount_percent,
                2
            );

            $discountAmount = number_format(
                (float) $item->discount_amount,
                2
            );

            $taxName = $item->tax_name
                ?? $item->tax?->tax_name
                ?? '-';

            $taxPercent = number_format(
                (float) $item->tax_percent,
                2
            );

            $taxAmount = number_format(
                (float) $item->tax_amount,
                2
            );

            $grandTotal = number_format(
                (float) $item->grand_total,
                2
            );

            $rows .= '
                <tr class="transition-colors hover:bg-gray-50
                    dark:hover:bg-gray-800/50">

                    <td class="border border-gray-300 px-2 py-2
                        text-center text-xs dark:border-gray-700">
                        '.($index + 1).'
                    </td>

                    <td class="border border-gray-200 px-2 py-2 text-center text-xs">
                        <span class="gpo-item-code">'.e($itemCode).'</span>
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-xs whitespace-nowrap dark:border-gray-700">
                        '.e($itemName).'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-xs dark:border-gray-700">
                        '.e($description).'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-center text-xs dark:border-gray-700">
                        '.e($uom).'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-xs whitespace-nowrap dark:border-gray-700">
                        '.e($journal).'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs dark:border-gray-700">
                        '.$requestedQty.'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs dark:border-gray-700">
                        '.$assignedQty.'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-xs whitespace-nowrap dark:border-gray-700">
                        '.e($supplierName).'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs whitespace-nowrap dark:border-gray-700">
                        Rp. '.$unitPrice.'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs dark:border-gray-700">
                        '.$discountPercent.' %
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs whitespace-nowrap dark:border-gray-700">
                        Rp '.$discountAmount.'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-xs whitespace-nowrap dark:border-gray-700">
                        '.e($taxName).'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs dark:border-gray-700">
                        '.$taxPercent.' %
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs whitespace-nowrap dark:border-gray-700">
                        Rp '.$taxAmount.'
                    </td>

                    <td class="border border-gray-300 px-2 py-2
                        text-right text-xs font-bold text-blue-700
                        whitespace-nowrap dark:border-gray-700">
                        Rp '.$grandTotal.'
                    </td>

                </tr>
            ';
        }

        /*
        |--------------------------------------------------------------------------
        | Render Table
        |--------------------------------------------------------------------------
        */

        return new HtmlString(
            '
            <style>
                .gpo-items-card{border:1px solid #DCE3ED;border-radius:12px;background:#fff;overflow:hidden}
                .gpo-items-titlebar{display:flex;align-items:center;gap:11px;min-height:54px;padding:9px 18px;background:linear-gradient(105deg,#102B55 0%,#173F7C 58%,#302F91 100%);color:#fff}
                .gpo-items-title-icon{width:34px;height:34px;display:flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,.35);border-radius:9px;background:rgba(255,255,255,.12);font-size:17px}
                .gpo-items-title{font-size:14px;font-weight:800;line-height:1.25}
                .gpo-items-subtitle{font-size:10px;color:#DBEAFE;margin-top:3px}
                .gpo-items-scroll{width:100%;overflow-x:auto;padding:10px 10px 0}
                .gpo-items-table{width:100%;min-width:1650px;border-collapse:separate;border-spacing:0;font-size:11px;color:#263449}
                .gpo-items-table thead th{background:#17366F;color:#fff;padding:9px 10px;text-align:left;font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;border-right:1px solid rgba(255,255,255,.12)}
                .gpo-items-table thead th:first-child{border-radius:6px 0 0 0}
                .gpo-items-table thead th:last-child{border-radius:0 6px 0 0;border-right:0}
                .gpo-items-table tbody td{padding:8px 10px;border-bottom:1px solid #E5E7EB;background:#fff;vertical-align:middle}
                .gpo-items-table tbody tr:nth-child(even) td{background:#F7F8FA}
                .gpo-items-table .gpo-center{text-align:center}
                .gpo-items-table .gpo-right{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
                .gpo-item-code{display:inline-block;padding:3px 7px;border-radius:5px;background:#EAF3FF;color:#1455A0;font-size:10px;font-weight:800;white-space:nowrap}
                .gpo-items-summary{display:flex;align-items:center;justify-content:space-between;gap:20px;min-width:1650px;padding:11px 16px;background:#F7F9FC;border-top:1px solid #DCE3ED;font-size:10px}
                .gpo-items-summary-label{color:#748196}
                .gpo-items-summary strong{color:#17366F;font-size:11px;font-weight:800}
                .gpo-items-summary-values{display:flex;align-items:center;gap:24px;white-space:nowrap}
                @media(max-width:700px){.gpo-items-summary{align-items:flex-start;flex-direction:column;gap:8px}.gpo-items-summary-values{width:100%;justify-content:space-between;gap:10px;flex-wrap:wrap}}
            </style>
            <div class="gpo-items-card">
                <div class="gpo-items-titlebar">
                    <div class="gpo-items-title-icon">▦</div>
                    <div>
                        <div class="gpo-items-title">Assignment Items</div>
                        <div class="gpo-items-subtitle">Read-only commercial and quantity snapshot from the Assignment Material Requisition.</div>
                    </div>
                </div>
                <div class="gpo-items-scroll">
                    <table class="gpo-items-table">
                        <thead>
                            <tr>
                                <th class="gpo-center">#</th>
                                <th class="gpo-center">Item Code</th>
                                <th>Item Name</th>
                                <th>Description</th>
                                <th class="gpo-center">UOM</th>
                                <th>Journal (COA)</th>
                                <th class="gpo-right">Requested</th>
                                <th class="gpo-right">Assigned</th>
                                <th>Supplier</th>
                                <th class="gpo-right">Unit Price</th>
                                <th class="gpo-right">Disc %</th>
                                <th class="gpo-right">Disc Amt</th>
                                <th>Tax</th>
                                <th class="gpo-right">Tax %</th>
                                <th class="gpo-right">Tax Amt</th>
                                <th class="gpo-right">Grand Total</th>
                            </tr>
                        </thead>
                        <tbody>'.$rows.'</tbody>
                    </table>
                </div>
                <div class="gpo-items-summary">
                    <div><span class="gpo-items-summary-label">Total Lines:</span> <strong>'.$totalLines.'</strong></div>
                    <div class="gpo-items-summary-values">
                        <div><span class="gpo-items-summary-label">Requested Qty:</span> <strong>'.number_format($totalRequestedQty, 2).'</strong></div>
                        <div><span class="gpo-items-summary-label">Assigned Qty:</span> <strong>'.number_format($totalAssignedQty, 2).'</strong></div>
                        <div><span class="gpo-items-summary-label">Total Amount:</span> <strong>Rp '.number_format($totalAmount, 2).'</strong></div>
                    </div>
                </div>
            </div>
            '
        );
    }

    protected static function renderEligibility(
        ?AssignmentMaterialRequisition $record
    ): HtmlString {

        if (! $record) {
            return new HtmlString(
                '<div class="text-sm text-gray-500">
                    Eligibility cannot be evaluated.
                </div>'
            );
        }

        $result = app(
            GeneratePurchaseOrderEligibilityService::class
        )->evaluate(
            (int) $record->getKey()
        );

        $checks = [];

        /*
        |--------------------------------------------------------------------------
        | Approval
        |--------------------------------------------------------------------------
        */

        $checks[] = [
            'label' =>
                'MR Approval',

            'passed' =>
                (bool) (
                    $result['approval']['required_steps_passed']
                    ?? false
                ),

            'detail' =>
                self::approvalEligibilityDetail(
                    $result
                ),
        ];

        /*
        |--------------------------------------------------------------------------
        | Items
        |--------------------------------------------------------------------------
        */

        $checks[] = [
            'label' =>
                'Assignment Items',

            'passed' =>
                (bool) (
                    $result['items']['passed']
                    ?? false
                ),

            'detail' =>
                implode(
                    ', ',
                    $result['items']['errors']
                    ?? []
                )
                ?: 'Items valid',
        ];

        /*
        |--------------------------------------------------------------------------
        | Supplier
        |--------------------------------------------------------------------------
        */

        $checks[] = [
            'label' =>
                'Supplier',

            'passed' =>
                (bool) (
                    $result['supplier']['passed']
                    ?? false
                ),

            'detail' =>
                implode(
                    ', ',
                    $result['supplier']['errors']
                    ?? []
                )
                ?: 'Supplier valid',
        ];

        /*
        |--------------------------------------------------------------------------
        | Existing PO
        |--------------------------------------------------------------------------
        */

        $checks[] = [
            'label' =>
                'Existing Purchase Order',

            'passed' =>
                (bool) (
                    $result['purchase_order']['passed']
                    ?? false
                ),

            'detail' =>
                ($result['purchase_order']['exists'] ?? false)
                    ? 'Purchase Order already exists'
                    : 'No Purchase Order exists',
        ];

        $rows = '';

        foreach ($checks as $check) {

            $passed = $check['passed'];

            $icon =
                $passed
                    ? '✓'
                    : '🔒';

            $badge =
                $passed
                    ? 'bg-green-50 text-green-700'
                    : 'bg-amber-50 text-amber-700';

            $rows .= '
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 py-3 last:border-0 dark:border-gray-800">

                    <div class="flex items-center gap-3">

                        <div class="text-base">
                            '.$icon.'
                        </div>

                        <div>
                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                '.e($check['label']).'
                            </div>

                            <div class="mt-1 text-xs text-gray-500">
                                '.e($check['detail']).'
                            </div>
                        </div>

                    </div>

                    <div class="rounded-full px-3 py-1 text-xs font-semibold '.$badge.'">
                        '.(
                            $passed
                                ? 'PASSED'
                                : 'BLOCKED'
                        ).'
                    </div>

                </div>
            ';
        }

        $eligible =
            (bool) (
                $result['eligible']
                ?? false
            );

        return new HtmlString(
            '
            <div class="rounded-lg border border-gray-200 dark:border-gray-700">

                <div class="divide-y divide-gray-100 px-4 dark:divide-gray-800">
                    '.$rows.'
                </div>

                <div class="border-t border-gray-200 bg-gray-50 px-4 py-4 dark:border-gray-700 dark:bg-gray-800">

                    <div class="flex items-center justify-between">

                        <div>
                            <div class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                Overall Eligibility
                            </div>

                            <div class="mt-1 text-base font-semibold '.(
                                $eligible
                                    ? 'text-green-600'
                                    : 'text-amber-600'
                            ).'">
                                '.(
                                    $eligible
                                        ? 'READY TO GENERATE PO'
                                        : 'NOT ELIGIBLE'
                                ).'
                            </div>
                        </div>

                        <div class="text-2xl">
                            '.(
                                $eligible
                                    ? '✓'
                                    : '🔒'
                            ).'
                        </div>

                    </div>

                </div>

            </div>
            '
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Approval Eligibility Detail
    |--------------------------------------------------------------------------
    */

    protected static function approvalEligibilityDetail(
        array $result
    ): string {

        $steps =
            $result['approval']['required_steps']
            ?? [];

        if (! $steps) {
            return 'No approval step information available.';
        }

        return collect($steps)
            ->map(
                fn (array $step): string =>
                    'L'
                    .($step['approval_level'] ?? '?')
                    .' '
                    .($step['role_name'] ?? 'Unknown')
                    .' = '
                    .($step['status'] ?? 'UNKNOWN')
            )
            ->implode(' | ');
    }

    /*
    |--------------------------------------------------------------------------
    | Status Classes
    |--------------------------------------------------------------------------
    */

    protected static function approvalStatusClass(
        string $status
    ): array {

        return match ($status) {

            'APPROVED' => [
                'dot' =>
                    'bg-green-500',

                'badge' =>
                    'bg-green-50 text-green-700',
            ],

            'PENDING' => [
                'dot' =>
                    'bg-amber-500',

                'badge' =>
                    'bg-amber-50 text-amber-700',
            ],

            'REJECTED' => [
                'dot' =>
                    'bg-red-500',

                'badge' =>
                    'bg-red-50 text-red-700',
            ],

            default => [
                'dot' =>
                    'bg-gray-400',

                'badge' =>
                    'bg-gray-100 text-gray-600',
            ],

        };
    }


    /*
    |--------------------------------------------------------------------------
    | Supporting Documents
    |--------------------------------------------------------------------------
    */

    protected static function renderSupportingDocuments(
        ?AssignmentMaterialRequisition $record
    ): HtmlString {

        if (! $record) {
            return new HtmlString(
                '<div class="text-sm text-gray-500">
                    No assignment found.
                </div>'
            );
        }

        $documents = $record
            ->documents()
            ->with('uploader')
            ->orderBy('id')
            ->get();

        if ($documents->isEmpty()) {
            return new HtmlString(
                '<div class="rounded-lg border border-dashed
                    border-gray-300 px-4 py-6 text-center
                    text-sm text-gray-500 dark:border-gray-700">
                    No supporting documents uploaded.
                </div>'
            );
        }

        $rows = '';

        foreach ($documents as $document) {

            $fileName = $document->file_name
                ?: basename($document->file_path);

            $documentType = $document->document_type ?: '-';

            $uploadedBy = $document->uploader?->name ?? '-';

            $uploadedAt = $document->created_at
                ? \App\Support\Timezone\UserTimezone::format(
                    $document->created_at,
                    'd M Y H:i:s'
                )
                : '-';

            $storage = \Illuminate\Support\Facades\Storage::disk(
                'public'
            );

            $exists = $storage->exists($document->file_path);

            $url = $exists
                ? $storage->url($document->file_path)
                : null;

            $viewAction = $url
                ? '<a href="'.e($url).'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="gpo-docs-action">
                        <span>◎</span> Open
                   </a>'
                : '<span class="whitespace-nowrap text-gray-400">
                        Unavailable
                   </span>';

            $downloadAction = $url
                ? '<a href="'.e($url).'"
                        download="'.e($fileName).'"
                        class="gpo-docs-action">
                        <span>↓</span> Download
                   </a>'
                : '<span class="whitespace-nowrap text-gray-400">
                        Unavailable
                   </span>';

            $rows .= '
                <tr class="border-b border-gray-100
                    last:border-0 dark:border-gray-800">

                    <td class="px-3 py-4 text-sm font-semibold
                        text-gray-900 dark:text-white">
                        '.e($fileName).'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4">
                        <span class="inline-flex rounded-md
                            bg-warning-50 px-2 py-1 text-xs
                            font-medium text-warning-700
                            dark:bg-warning-400/10
                            dark:text-warning-400">
                            '.e($documentType).'
                        </span>
                    </td>

                    <td class="whitespace-nowrap px-3 py-4
                        text-sm text-gray-700 dark:text-gray-300">
                        '.e($uploadedBy).'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4
                        text-sm text-gray-700 dark:text-gray-300">
                        '.e($uploadedAt).'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4
                        text-sm">
                        '.$viewAction.'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4
                        text-sm">
                        '.$downloadAction.'
                    </td>

                </tr>
            ';
        }

        return new HtmlString(
            '
            <style>
                .gpo-docs-card{border:1px solid #DCE3ED;border-radius:12px;background:#fff;overflow:hidden}
                .gpo-docs-titlebar{display:flex;align-items:center;gap:11px;min-height:54px;padding:9px 18px;background:linear-gradient(105deg,#102B55 0%,#173F7C 58%,#302F91 100%);color:#fff}
                .gpo-docs-title-icon{width:34px;height:34px;display:flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,.35);border-radius:9px;background:rgba(255,255,255,.12);font-size:17px}
                .gpo-docs-title{font-size:14px;font-weight:800;line-height:1.25}
                .gpo-docs-subtitle{font-size:10px;color:#DBEAFE;margin-top:3px}
                .gpo-docs-scroll{overflow-x:auto;padding:10px}
                .gpo-docs-table{width:100%;min-width:1050px;border-collapse:separate;border-spacing:0;font-size:11px;color:#263449}
                .gpo-docs-table thead th{background:#17366F;color:#fff;padding:9px 10px;text-align:left;font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap}
                .gpo-docs-table thead th:first-child{border-radius:6px 0 0 0}
                .gpo-docs-table thead th:last-child{border-radius:0 6px 0 0}
                .gpo-docs-table tbody td{padding:9px 10px;border-bottom:1px solid #E5E7EB;background:#fff;vertical-align:middle}
                .gpo-docs-table tbody tr:nth-child(even) td{background:#F7F8FA}
                .gpo-docs-type{display:inline-block;padding:3px 7px;border-radius:5px;background:#EAF3FF;color:#1455A0;font-size:9px;font-weight:800;white-space:nowrap}
                .gpo-docs-action{font-size:10px;font-weight:700;color:#1455A0;white-space:nowrap;text-decoration:none}
                .gpo-docs-action:hover{text-decoration:underline}
            </style>
            <div class="gpo-docs-card">
                <div class="gpo-docs-titlebar">
                    <div class="gpo-docs-title-icon">▤</div>
                    <div>
                        <div class="gpo-docs-title">Supporting Documents</div>
                        <div class="gpo-docs-subtitle">Supplier quotations and other supporting documents for this Assignment Material Requisition.</div>
                    </div>
                </div>
                <div class="gpo-docs-scroll">
                    <table class="gpo-docs-table">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Type</th>
                                <th>Uploaded By</th>
                                <th>Uploaded At</th>
                                <th>View</th>
                                <th>Download</th>
                            </tr>
                        </thead>
                        <tbody>'.$rows.'</tbody>
                    </table>
                </div>
            </div>
            '
        );
    }

    protected static function renderInfoBox(
        ?string $value
    ): HtmlString {
        return new HtmlString(
            '<div style="
                display:flex;
                align-items:center;
                min-height:42px;
                width:100%;
                min-width:0;
                box-sizing:border-box;
                padding:10px 12px;
                border:1px solid #DCE3ED;
                border-radius:7px;
                background:#F7F9FC;
                color:#263449;
                font-size:12px;
                font-weight:600;
                line-height:1.5;
                overflow-wrap:anywhere;
            ">'.e($value ?: '-').'</div>'
        );
    }

}