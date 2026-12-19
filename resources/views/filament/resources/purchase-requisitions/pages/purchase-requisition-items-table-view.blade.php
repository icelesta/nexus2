@php
    /*
    |--------------------------------------------------------------------------
    | MATERIAL REQUISITION ITEMS - READ ONLY
    |--------------------------------------------------------------------------
    | Existing relationships, commercial values and summary calculations kept.
    */
    $items = $record?->items ?? collect();

    /*
    |--------------------------------------------------------------------------
    | Assigned Quantity
    |--------------------------------------------------------------------------
    | Sum assigned_qty from all AMR Items linked to each MR Item.
    | Exclude Rejected and Cancelled assignments.
    */
    $assignedQtyByMrItem = \App\Models\AssignmentMaterialRequisitionItem::query()
        ->whereIn('purchase_requisition_item_id', $items->pluck('id'))
        ->whereNotIn('status', [
            \App\Models\AssignmentMaterialRequisitionItem::STATUS_REJECTED,
            \App\Models\AssignmentMaterialRequisitionItem::STATUS_CANCELLED,
        ])
        ->selectRaw('purchase_requisition_item_id, SUM(assigned_qty) as assigned_qty')
        ->groupBy('purchase_requisition_item_id')
        ->get()
        ->keyBy('purchase_requisition_item_id');    

    $summary = [
        'total_lines' => $items->count(),
        'total_qty' => $items->sum('quantity'),
        'estimated_amount' => $items->sum(
            fn ($item) => $item->quantity * $item->estimated_unit_price
        ),
    ];

    $commercialAmount = $items->sum(
        fn ($item) => $item->latestAssignmentMaterialRequisitionItem?->grand_total ?? 0
    );
@endphp

<style>
    .mr-items-card{overflow:hidden;border:1px solid #DCE3ED;border-radius:12px;background:#fff;box-shadow:0 2px 6px rgba(15,42,85,.07)}
    .mr-items-titlebar{display:flex;align-items:center;gap:12px;min-height:54px;padding:9px 18px;background:linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%)}
    .mr-items-title-icon{display:flex;width:38px;height:38px;flex:0 0 38px;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,.24);border-radius:9px;background:rgba(255,255,255,.10);color:#fff}
    .mr-items-title{margin:0;color:#fff;font-size:15px;font-weight:800;line-height:1.35}
    .mr-items-subtitle{margin-top:2px;color:#DBEAFE;font-size:11px;line-height:1.35}
    .mr-items-table-wrap{width:100%;overflow-x:auto;padding:10px 10px 0}
    .mr-items-table{width:100%;min-width:1500px;border-collapse:separate;border-spacing:0;table-layout:auto;color:#263449;font-size:11px}
    .mr-items-table thead th{padding:9px 10px;border-right:1px solid rgba(255,255,255,.10);background:#17366F;color:#fff;font-size:10px;font-weight:800;letter-spacing:.025em;line-height:1.25;text-align:left;text-transform:uppercase;white-space:nowrap}
    .mr-items-table thead th:first-child{border-top-left-radius:7px;text-align:center}
    .mr-items-table thead th:last-child{border-top-right-radius:7px;border-right:0}
    .mr-items-table tbody td{padding:9px 10px;border-bottom:1px solid #E5E7EB;color:#263449;font-size:11px;line-height:1.45;vertical-align:middle}
    .mr-items-table tbody tr:nth-child(odd) td{background:#fff}
    .mr-items-table tbody tr:nth-child(even) td{background:#F7F8FA}
    .mr-items-table tbody tr:last-child td{border-bottom:0}
    .mr-items-code{display:inline-block;padding:3px 8px;border:1px solid #B7D3F7;border-radius:5px;background:#EAF3FF;color:#1455A0;font-size:10px;font-weight:800;line-height:1.25;white-space:nowrap}
    .mr-items-number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
    .mr-items-center{text-align:center;white-space:nowrap}
    .mr-items-muted{color:#6B7280}
    .mr-items-footer{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 18px;border-top:1px solid #DCE3ED;background:#F7F9FC;color:#263449;font-size:11px}
    .mr-items-footer-group{display:flex;align-items:center;justify-content:flex-end;gap:28px;flex-wrap:wrap}
    .mr-items-footer strong{color:#17366F;font-weight:800}
    .mr-items-empty{padding:30px 16px!important;color:#6B7280!important;text-align:center}
    @media(max-width:767px){.mr-items-footer{align-items:flex-start;flex-direction:column}.mr-items-footer-group{justify-content:flex-start;gap:16px}}
</style>

<div class="mr-items-card">

    {{-- SECTION HEADER --}}
    <div class="mr-items-titlebar">
        <div class="mr-items-title-icon">
            <x-heroicon-o-cube style="width:25px;height:25px;color:#FFFFFF;" />
        </div>
        <div>
            <h2 class="mr-items-title">Material Requisition Items</h2>
            <div class="mr-items-subtitle">
                Requested items and current commercial assignment from Assignment Material Requisition.
            </div>
        </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="mr-items-table-wrap">
        <table class="mr-items-table">
            <thead>
                <tr>
                    <th style="width:44px;text-align:center;">#</th>
                    <th>Item Code</th>
                    <th style="min-width:190px;">Item Name</th>
                    <th style="min-width:180px;">Description</th>
                    <th style="text-align:right;">Qty</th>
                    <th style="text-align:right;">Assigned Qty</th>
                    <th style="text-align:center;">UOM</th>
                    <th style="text-align:center;">Required Date</th>
                    <th style="min-width:150px;">Warehouse</th>
                    <th style="min-width:190px;">Journal (COA)</th>
                    <th style="min-width:130px;">Supplier</th>
                    <th style="text-align:right;">Unit Price</th>
                    <th style="text-align:right;">Discount</th>
                    <th style="text-align:right;">Tax</th>
                    <th style="text-align:right;">Tax Amount</th>
                    <th style="text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @if ($items->isEmpty())
                    <tr>
                        <td colspan="16" class="mr-items-empty">No material items.</td>
                    </tr>
                @else
                    @foreach ($items as $index => $item)
                        @php
                            $assignmentItem = $item->latestAssignmentMaterialRequisitionItem;
                        @endphp
                        @php
                            $assignedQty = (float) (
                                $assignedQtyByMrItem->get($item->getKey())?->assigned_qty ?? 0
                            );
                        @endphp                        
                        <tr>
                            <td class="mr-items-center">{{ $index + 1 }}</td>

                            <td>
                                <span class="mr-items-code">{{ $item->item?->item_code ?? '-' }}</span>
                            </td>

                            <td>{{ $item->item?->item_name ?? '-' }}</td>
                            <td>{{ $item->remarks ?? '-' }}</td>

                            <td class="mr-items-number">
                                {{ number_format($item->quantity, 2) }}
                            </td>

                            <td class="mr-items-number" style="font-weight:800;color:#17366F;">
                                {{ number_format($assignedQty, 2) }}
                            </td>

                            <td class="mr-items-center">{{ $item->uom?->uom_name ?? '-' }}</td>

                            <td class="mr-items-center">
                                {{ $item->required_date?->format('d-M-Y') ?? '-' }}
                            </td>

                            <td>{{ $item->warehouse?->warehouse_name ?? '-' }}</td>
                            <td>{{ $item->allocationJournal?->display_name ?? '-' }}</td>
                            <td>{{ $assignmentItem?->supplier?->supplier_name ?? '-' }}</td>

                            <td class="mr-items-number">
                                @if ($assignmentItem)
                                    Rp {{ number_format($assignmentItem->unit_price ?? 0, 2) }}
                                @else
                                    -
                                @endif
                            </td>

                            <td class="mr-items-number">
                                @if ($assignmentItem)
                                    {{ number_format($assignmentItem->discount_percent ?? 0, 2) }}%
                                @else
                                    -
                                @endif
                            </td>

                            <td class="mr-items-number">
                                @if ($assignmentItem)
                                    <div>{{ $assignmentItem->tax_name ?? '-' }}</div>
                                    <div class="mr-items-muted" style="font-size:10px;">
                                        {{ number_format($assignmentItem->tax_percent ?? 0, 2) }}%
                                    </div>
                                @else
                                    -
                                @endif
                            </td>

                            <td class="mr-items-number">
                                @if ($assignmentItem)
                                    Rp {{ number_format($assignmentItem->tax_amount ?? 0, 2) }}
                                @else
                                    -
                                @endif
                            </td>

                            <td class="mr-items-number">
                                @if ($assignmentItem)
                                    Rp {{ number_format($assignmentItem->grand_total ?? 0, 2) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>

    {{-- SUMMARY FOOTER --}}
    <div class="mr-items-footer">
        <div>
            <strong>Total Lines :</strong>
            {{ number_format($summary['total_lines'] ?? 0) }}
        </div>

        <div class="mr-items-footer-group">
            <div>
                <strong>Total Qty :</strong>
                {{ number_format($summary['total_qty'] ?? 0, 2) }}
            </div>

            <div>
                <strong>Commercial Amount :</strong>
                Rp {{ number_format($commercialAmount, 2) }}
            </div>
        </div>
    </div>

</div>