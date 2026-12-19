<div>
@php
    /*
    |--------------------------------------------------------------------------
    | PURCHASE ORDER INFORMATION - READ ONLY
    |--------------------------------------------------------------------------
    | UI standardized with Material Requisition Items.
    | Existing data bindings and calculations are preserved.
    */
@endphp

<style>
    .po-items-card {
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    .po-items-titlebar {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 54px;
        padding: 9px 18px;
        background: linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    .po-items-title-icon {
        display: flex;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255,255,255,.24);
        border-radius: 9px;
        background: rgba(255,255,255,.10);
        color: #fff;
    }

    .po-items-title {
        margin: 0;
        color: #fff;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.35;
    }

    .po-items-subtitle {
        margin-top: 2px;
        color: #DBEAFE;
        font-size: 11px;
        line-height: 1.35;
    }

    .po-items-table-wrap {
        width: 100%;
        overflow-x: auto;
        overflow-y: auto;
        max-height: 500px;
        padding: 10px 10px 0;
    }

    .po-items-table {
        width: 100%;
        min-width: 1600px;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: auto;
        color: #263449;
        font-size: 11px;
    }

    .po-items-table thead th {
        position: sticky;
        top: 0;
        z-index: 30;
        padding: 9px 10px;
        border-right: 1px solid rgba(255,255,255,.10);
        background: #17366F;
        color: #fff;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .025em;
        line-height: 1.25;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .po-items-table thead th:first-child {
        border-top-left-radius: 7px;
        text-align: center;
    }

    .po-items-table thead th:last-child {
        border-top-right-radius: 7px;
        border-right: 0;
    }

    .po-items-table tbody td {
        padding: 9px 10px;
        border-bottom: 1px solid #E5E7EB;
        color: #263449;
        font-size: 11px;
        line-height: 1.45;
        vertical-align: middle;
    }

    .po-items-table tbody tr:nth-child(odd) td {
        background: #fff;
    }

    .po-items-table tbody tr:nth-child(even) td {
        background: #F7F8FA;
    }

    .po-items-table tbody tr:hover td {
        background: #EEF4FC;
    }

    .po-items-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .po-items-code {
        display: inline-block;
        padding: 3px 8px;
        border: 1px solid #B7D3F7;
        border-radius: 5px;
        background: #EAF3FF;
        color: #1455A0;
        font-size: 10px;
        font-weight: 800;
        line-height: 1.25;
        white-space: nowrap;
    }

    .po-items-number {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .po-items-center {
        text-align: center;
        white-space: nowrap;
    }

    .po-items-muted {
        color: #6B7280;
    }

    .po-items-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 12px 18px;
        border-top: 1px solid #DCE3ED;
        background: #F7F9FC;
        color: #263449;
        font-size: 11px;
    }

    .po-items-footer-group {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 22px;
        flex-wrap: wrap;
    }

    .po-items-footer strong {
        color: #17366F;
        font-weight: 800;
    }

    .po-items-footer .po-total-discount strong {
        color: #DC2626;
    }

    .po-items-grand-total {
        padding-left: 18px;
        border-left: 1px solid #DCE3ED;
        font-size: 13px;
    }

    .po-items-empty {
        padding: 30px 16px !important;
        color: #6B7280 !important;
        text-align: center;
    }

    @media(max-width:767px) {
        .po-items-footer {
            align-items: flex-start;
            flex-direction: column;
        }

        .po-items-footer-group {
            justify-content: flex-start;
            gap: 16px;
        }

        .po-items-grand-total {
            padding-left: 0;
            border-left: 0;
        }
    }
</style>

<div class="po-items-card" wire:loading.class="opacity-60">

    {{-- SECTION HEADER --}}
    <div class="po-items-titlebar">
        <div class="po-items-title-icon">
            <x-heroicon-o-cube style="width:25px;height:25px;color:#FFFFFF;" />
        </div>

        <div>
            <h2 class="po-items-title">Purchase Order Information</h2>
            <div class="po-items-subtitle">
                General information and commercial details of this Purchase Order.
            </div>
        </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="po-items-table-wrap">
        <table class="po-items-table">
            <thead>
                <tr>
                    <th style="width:44px;text-align:center;">#</th>
                    <th>Item Code</th>
                    <th style="min-width:170px;">Item Name</th>
                    <th style="min-width:180px;">Description</th>
                    <th style="text-align:center;">UOM</th>
                    <th style="min-width:170px;">Journal (COA)</th>
                    <th style="text-align:right;">Qty</th>
                    <th style="min-width:140px;">Supplier</th>
                    <th style="text-align:right;">Unit Price</th>
                    <th style="text-align:right;">Discount</th>
                    <th>Tax</th>
                    <th style="text-align:right;">Tax Amount</th>
                    <th style="text-align:right;">Amount</th>
                    <th style="text-align:center;">Status</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($items as $item)

                    @php
                        $statusColor = match ($item->status) {
                            'Open'               => 'success',
                            'Partially Received' => 'warning',
                            'Received'           => 'primary',
                            'Cancelled'          => 'danger',
                            default              => 'gray',
                        };
                    @endphp

                    <tr wire:key="purchase-order-item-{{ $item->id }}">

                        <td class="po-items-center">
                            {{ $loop->iteration }}
                        </td>

                        <td>
                            <span class="po-items-code">
                                {{ $item->item_code }}
                            </span>
                        </td>

                        <td>{{ $item->item_name }}</td>

                        <td>{{ $item->item_description ?: '-' }}</td>

                        <td class="po-items-center">
                            {{ $item->uom_name }}
                        </td>

                        <td>
                            {{
                                $item
                                    ->assignmentMaterialRequisitionItem
                                    ?->purchaseRequisitionItem
                                    ?->allocationJournal
                                    ?->display_name
                                    ?? '-'
                            }}
                        </td>

                        <td class="po-items-number">
                            {{ number_format((float) $item->ordered_qty, 2) }}
                        </td>

                        <td>
                            {{ $item->supplier?->supplier_name ?? '-' }}
                        </td>

                        <td class="po-items-number">
                            Rp {{ number_format((float) $item->unit_price, 2) }}
                        </td>

                        <td class="po-items-number">
                            <div>
                                {{ number_format((float) $item->discount_percent, 2) }} %
                            </div>
                            <div class="po-items-muted" style="font-size:10px;">
                                Rp {{ number_format((float) $item->discount_amount, 2) }}
                            </div>
                        </td>

                        <td>
                            <div>{{ $item->tax_name ?: '-' }}</div>

                            @if($item->tax_percent)
                                <div class="po-items-muted" style="font-size:10px;">
                                    {{ number_format((float)$item->tax_percent, 2) }} %
                                </div>
                            @endif
                        </td>

                        <td class="po-items-number">
                            Rp {{ number_format((float) $item->tax_amount, 2) }}
                        </td>

                        <td class="po-items-number">
                            <strong style="color:#173F7C;">
                                Rp {{ number_format((float) $item->grand_total, 2) }}
                            </strong>
                        </td>

                        <td class="po-items-center">
                            <x-filament::badge :color="$statusColor">
                                {{ $item->status }}
                            </x-filament::badge>
                        </td>

                    </tr>

                @empty
                    <tr>
                        <td colspan="14" class="po-items-empty">
                            No Purchase Order Items
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- SUMMARY FOOTER --}}
    <div class="po-items-footer">

        <div>
            <strong>Total Lines :</strong>
            {{ number_format($this->totalItems) }}

            <span style="margin-left:14px;">
                <strong>Ordered Qty :</strong>
                {{ number_format($this->totalOrderedQty, 2) }}
            </span>
        </div>

        <div class="po-items-footer-group">

            <div>
                <strong>Gross :</strong>
                Rp {{ number_format($this->totalGrossAmount, 2) }}
            </div>

            <div class="po-total-discount">
                <strong>Discount :</strong>
                Rp {{ number_format($this->totalDiscountAmount, 2) }}
            </div>

            <div>
                <strong>Tax :</strong>
                Rp {{ number_format($this->totalTaxAmount, 2) }}
            </div>

            <div class="po-items-grand-total">
                <strong>Grand Total :</strong>
                <strong>
                    Rp {{ number_format($this->grandTotal, 2) }}
                </strong>
            </div>

        </div>
    </div>

</div>