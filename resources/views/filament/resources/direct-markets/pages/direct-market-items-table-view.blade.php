@php

    /*
    |--------------------------------------------------------------------------
    | DIRECT MARKET ITEMS
    |--------------------------------------------------------------------------
    |
    | Base data:
    |   Direct Market Item
    |
    | Commercial snapshot:
    |   Assignment Direct Market Item
    |
    | Commercial snapshot is displayed ONLY after ADM final approval
    | (Approval 2/2).
    |
    */

    $items = $record?->items ?? collect();

    $items->loadMissing([
        'item',
        'uom',
    ]);

    /*
    |--------------------------------------------------------------------------
    | RESOLVE FINAL ADM APPROVAL
    |--------------------------------------------------------------------------
    */

    $assignment = \App\Models\AssignmentDirectMarket::query()
        ->with([
            'items.directMarketItem',
            'items.item',
            'items.uom',
            'items.supplier',
            'items.tax',
        ])
        ->where(
            'direct_market_id',
            $record?->getKey()
        )
        ->latest('id')
        ->first();

    $approvalTransaction = $assignment
    ? \App\Models\ApprovalTransaction::query()
        ->where(
            'document_type',
            'ASSIGNMENT_DIRECT_MARKET'
        )
        ->where(
            'document_id',
            $assignment->getKey()
        )
        ->latest('id')
        ->first()
    : null;

    $admApproved =
        $assignment !== null
        && $assignment->status === 'Approved'
        && $approvalTransaction?->status === 'APPROVED';

    /*
    |--------------------------------------------------------------------------
    | MAP ADM ITEMS
    |--------------------------------------------------------------------------
    |
    | direct_market_item_id is the bridge between DM item
    | and ADM item.
    |
    */

    $assignmentItems = $assignment?->items
        ?->keyBy('direct_market_item_id')
        ?? collect();

    /*
    |--------------------------------------------------------------------------
    | SUMMARY
    |--------------------------------------------------------------------------
    */

    $summary = [

        'total_lines' =>
            $items->count(),

        'total_qty' =>
            $items->sum(
                fn ($item): float =>
                    (float) $item->qty
            ),

        'commercial_amount' =>
            $admApproved
                ? $assignmentItems->sum(
                    fn ($assignmentItem): float =>
                        (float) $assignmentItem->grand_total
                )
                : 0,

    ];


@endphp

<div id="dm-items-card">

<style>

    #dm-items-card {
        overflow: hidden;
        width: 100%;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    #dm-items-card .dm-items-titlebar {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 54px;
        padding: 9px 18px;
        background: linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    #dm-items-card .dm-items-title-icon {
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

    #dm-items-card .dm-items-title {
        margin: 0;
        color: #fff;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.35;
    }

    #dm-items-card .dm-items-subtitle {
        margin-top: 2px;
        color: #DBEAFE;
        font-size: 11px;
        line-height: 1.35;
    }

    #dm-items-card .dm-items-table-wrap {
        width: 100%;
        overflow-x: auto;
        padding: 10px 10px 0;
    }

    #dm-items-card table {
        width: 100%;
        min-width: 1150px;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: auto;
        color: #263449;
        font-size: 11px;
    }

    #dm-items-card thead th {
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

    #dm-items-card thead th:first-child {
        border-top-left-radius: 7px;
        text-align: center;
    }

    #dm-items-card thead th:last-child {
        border-top-right-radius: 7px;
        border-right: 0;
    }

    #dm-items-card tbody td {
        padding: 9px 10px;
        border-bottom: 1px solid #E5E7EB;
        color: #263449;
        font-size: 11px;
        line-height: 1.45;
        vertical-align: middle;
    }

    #dm-items-card tbody tr:nth-child(odd) td {
        background: #fff;
    }

    #dm-items-card tbody tr:nth-child(even) td {
        background: #F7F8FA;
    }

    #dm-items-card tbody tr:last-child td {
        border-bottom: 0;
    }

    #dm-items-card .dm-items-code {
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

    #dm-items-card .dm-items-footer {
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

    #dm-items-card .dm-items-footer-group {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 28px;
        flex-wrap: wrap;
    }

    #dm-items-card .dm-items-footer strong {
        color: #17366F;
        font-weight: 800;
    }

    #dm-items-card .dm-items-empty {
        padding: 30px 16px !important;
        color: #6B7280 !important;
        text-align: center;
    }

    @media(max-width:767px) {
        #dm-items-card .dm-items-footer {
            align-items: flex-start;
            flex-direction: column;
        }

        #dm-items-card .dm-items-footer-group {
            justify-content: flex-start;
            gap: 16px;
        }
    }
</style>

    {{-- ============================================================= --}}
    {{-- Direct Market Items Table --}}
    {{-- ============================================================= --}}


    <div class="dm-items-titlebar">
        <div class="dm-items-title-icon">
            <x-heroicon-o-cube style="width:25px;height:25px;color:#FFFFFF;" />
        </div>

        <div>
            <h2 class="dm-items-title">Direct Market Items</h2>
            <div class="dm-items-subtitle">
                Requested items and current commercial assignment from Assignment Direct Market.
            </div>
        </div>
    </div>    

        <div class="dm-items-table-wrap">

            <table
                class="
                    min-w-full
                    divide-y
                    divide-gray-200
                    dark:divide-gray-700
                "
            >

                <thead
                    class="
                        bg-gray-50
                        dark:bg-gray-800
                        border-b
                        text-xs
                        uppercase
                        tracking-wider
                        font-semibold
                        text-gray-700
                        dark:text-gray-300
                    "
                >

                    <tr>

                        {{-- # --}}
                        <th class="w-10 px-4 py-3 text-center">
                            #
                        </th>

                        {{-- ITEM CODE --}}
                        <th class="w-32 px-4 py-3 text-left">
                            ITEM CODE
                        </th>

                        {{-- ITEM NAME --}}
                        <th class="w-56 px-4 py-3 text-left">
                            ITEM NAME
                        </th>

                        {{-- ITEM REMARK --}}
                        <th class="w-64 px-4 py-3 text-left">
                            ITEM REMARK
                        </th>

                        {{-- UOM --}}
                        <th class="w-20 px-4 py-3 text-center">
                            UOM
                        </th>

                        {{-- REQUESTED QTY --}}
                        <th class="w-28 px-4 py-3 text-center">
                            REQUESTED QTY
                        </th>

                        @if($admApproved)

                            {{-- ASSIGNED QTY --}}
                            <th class="w-28 px-4 py-3 text-center">
                                ASSIGNED QTY
                            </th>

                            {{-- SUPPLIER --}}
                            <th class="w-56 px-4 py-3 text-left">
                                SUPPLIER
                            </th>

                            {{-- UNIT PRICE --}}
                            <th class="w-36 px-4 py-3 text-right">
                                UNIT PRICE
                            </th>

                            {{-- DISC % --}}
                            <th class="w-24 px-4 py-3 text-right">
                                DISC %
                            </th>

                            {{-- DISC AMT --}}
                            <th class="w-36 px-4 py-3 text-right">
                                DISC AMT
                            </th>

                            {{-- AMOUNT --}}
                            <th class="w-40 px-4 py-3 text-right">
                                AMOUNT
                            </th>

                        @else

                            {{-- REQUIRED DATE --}}
                            <th class="w-40 px-4 py-3 text-center">
                                REQUIRED DATE
                            </th>

                            {{-- JOURNAL (COA) --}}
                            <th class="w-72 px-4 py-3 text-left">
                                JOURNAL (COA)
                            </th>

                        @endif

                    </tr>

                </thead>


                <tbody
                    class="
                        bg-white
                        dark:bg-gray-900
                    "
                >

                    @if($items->isEmpty())

                        <tr>

                            <td
                                colspan="{{ $admApproved ? 12 : 8 }}"
                                class="
                                    px-6
                                    py-10
                                    text-center
                                    text-gray-500
                                "
                            >
                                No Direct Market items.
                            </td>

                        </tr>

                    @else

                        @foreach($items as $index => $item)

                            @php

                                /*
                                |--------------------------------------------------------------------------
                                | ADM SNAPSHOT
                                |--------------------------------------------------------------------------
                                */

                                $assignmentItem =
                                    $assignmentItems->get(
                                        $item->getKey()
                                    );

                            @endphp


                            <tr
                                class="
                                    {{
                                        $loop->even
                                            ? 'bg-gray-50 dark:bg-gray-800/40'
                                            : 'bg-white dark:bg-gray-900'
                                    }}
                                "
                            >

                                {{-- # --}}
                                <td
                                    class="
                                        px-4
                                        py-3
                                        text-center
                                        align-middle
                                    "
                                >
                                    {{ $index + 1 }}
                                </td>


                                {{-- ITEM CODE --}}
                                <td
                                    class="
                                        px-4
                                        py-3
                                        align-middle
                                    "
                                >
                                    <span class="dm-items-code">
                                        {{ $item->item?->item_code ?? '-' }}
                                    </span>
                                </td>


                                {{-- ITEM NAME --}}
                                <td
                                    class="
                                        px-4
                                        py-3
                                        align-middle
                                        font-medium
                                    "
                                >
                                    {{
                                        $item->item?->item_name
                                        ?? '-'
                                    }}
                                </td>


                                {{-- ITEM REMARK --}}
                                <td
                                    class="
                                        px-4
                                        py-3
                                        align-middle
                                    "
                                >
                                    {{
                                        $item->remarks
                                        ?? '-'
                                    }}
                                </td>


                                {{-- UOM --}}
                                <td
                                    class="
                                        px-4
                                        py-3
                                        text-center
                                        align-middle
                                    "
                                >
                                    {{
                                        $item->uom?->uom_code
                                        ?? $item->uom?->uom_name
                                        ?? '-'
                                    }}
                                </td>


                                {{-- REQUESTED QTY --}}
                                <td
                                    class="
                                        px-4
                                        py-3
                                        text-center
                                        align-middle
                                    "
                                >
                                    {{ number_format(
                                        (float) $item->qty,
                                        2
                                    ) }}
                                </td>


                                @if($admApproved)

                                    {{-- ASSIGNED QTY --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            text-center
                                            align-middle
                                        "
                                    >
                                        {{ number_format(
                                            (float) (
                                                $assignmentItem?->assigned_qty
                                                ?? 0
                                            ),
                                            2
                                        ) }}
                                    </td>


                                    {{-- SUPPLIER --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            align-middle
                                        "
                                    >
                                        {{
                                            $assignmentItem
                                                ?->supplier
                                                ?->supplier_name
                                            ?? '-'
                                        }}
                                    </td>


                                    {{-- UNIT PRICE --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            text-right
                                            align-middle
                                        "
                                    >
                                        Rp
                                        {{ number_format(
                                            (float) (
                                                $assignmentItem
                                                    ?->unit_price
                                                ?? 0
                                            ),
                                            2,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>


                                    {{-- DISC % --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            text-right
                                            align-middle
                                        "
                                    >
                                        {{ number_format(
                                            (float) (
                                                $assignmentItem
                                                    ?->discount_percent
                                                ?? 0
                                            ),
                                            2,
                                            ',',
                                            '.'
                                        ) }}%
                                    </td>


                                    {{-- DISC AMT --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            text-right
                                            align-middle
                                        "
                                    >
                                        Rp
                                        {{ number_format(
                                            (float) (
                                                $assignmentItem
                                                    ?->discount_amount
                                                ?? 0
                                            ),
                                            2,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>


                                    {{-- AMOUNT --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            text-right
                                            align-middle
                                            font-semibold
                                        "
                                    >
                                        Rp
                                        {{ number_format(
                                            (float) (
                                                $assignmentItem
                                                    ?->grand_total
                                                ?? 0
                                            ),
                                            2,
                                            ',',
                                            '.'
                                        ) }}
                                    </td>

                                @else

                                    {{-- REQUIRED DATE --}}
                                    <td
                                        class="
                                            px-4
                                            py-3
                                            text-center
                                            align-middle
                                        "
                                    >
                                        {{
                                            $item->required_date
                                                ?->format('d-M-Y')
                                            ?? '-'
                                        }}
                                    </td>

                                    {{-- JOURNAL (COA) --}}
                                    <td class="px-4 py-3 align-middle">
                                        {{ $item->allocationJournal?->display_name ?? '-' }}
                                    </td>                                  


                                @endif

                            </tr>

                        @endforeach

                    @endif

                </tbody>

            </table>

        </div>


        {{-- SUMMARY FOOTER --}}
        <div class="dm-items-footer">

            <div>
                <strong>Total Lines :</strong>
                {{ number_format($summary['total_lines'] ?? 0) }}
            </div>

            <div class="dm-items-footer-group">

                <div>
                    <strong>Total Qty :</strong>
                    {{ number_format($summary['total_qty'] ?? 0, 2) }}
                </div>

                @if ($admApproved)
                    <div>
                        <strong>Commercial Amount :</strong>
                        <span>
                            Rp {{ number_format($summary['commercial_amount'] ?? 0, 2, ',', '.') }}
                        </span>
                    </div>
                @endif

            </div>
        </div>

</div>