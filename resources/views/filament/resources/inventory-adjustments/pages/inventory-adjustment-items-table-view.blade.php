@php
    $items = $record?->items ?? collect();

    $formatQty = static function ($value): string {
        return number_format((float) ($value ?? 0), 2, ',', '.');
    };

    $formatMoney = static function ($value): string {
        return number_format((float) ($value ?? 0), 2, ',', '.');
    };

    $summary = [
        'lines' => $items->count(),
        'increase' => $items->where('adjustment_type', 'INCREASE')->count(),
        'decrease' => $items->where('adjustment_type', 'DECREASE')->count(),
        'increase_qty' => $items->where('adjustment_type', 'INCREASE')
            ->sum(fn ($item) => (float) $item->quantity),
        'decrease_qty' => $items->where('adjustment_type', 'DECREASE')
            ->sum(fn ($item) => (float) $item->quantity),
        'total_cost' => $items->sum(fn ($item) => (float) $item->total_cost),
    ];

    $valuationLabels = [
        'MANUAL_COST' => 'Manual Cost',
        'LATEST_AVERAGE_COST' => 'Latest Average Cost',
        'AVERAGE_COST' => 'Average Cost',
    ];
@endphp

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

    {{-- NAVY SECTION HEADER --}}
    <div
        class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
        style="background-color: #142B49;"
    >
        <div>
            <h3 class="text-sm font-bold tracking-wide" style="color: #FFFFFF;">
                Inventory Adjustment Items
            </h3>
            <p class="mt-1 text-xs" style="color: #D6E4F5;">
                Item details, stock quantity and valuation information
            </p>
        </div>

        <div
            class="rounded-lg border px-3 py-2 text-xs font-semibold"
            style="color: #FFFFFF; background-color: rgba(255,255,255,.10); border-color: rgba(255,255,255,.25);"
        >
            {{ $summary['lines'] }} Item Lines
        </div>
    </div>

    {{-- ITEMS TABLE --}}
    <div class="w-full overflow-x-auto">
        <table class="w-full min-w-[1700px] table-fixed border-collapse text-xs">

            <colgroup>
                <col style="width: 48px;">
                <col style="width: 110px;">
                <col style="width: 230px;">
                <col style="width: 105px;">
                <col style="width: 85px;">
                <col style="width: 100px;">
                <col style="width: 150px;">
                <col style="width: 125px;">
                <col style="width: 135px;">
                <col style="width: 100px;">
                <col style="width: 100px;">
                <col style="width: 135px;">
                <col style="width: 135px;">
                <col style="width: 190px;">
            </colgroup>

            <thead style="background-color: #10233D; color: #FFFFFF;">
                <tr class="text-[10px] font-bold uppercase tracking-wide">
                    <th class="px-3 py-4 text-center">#</th>
                    <th class="px-3 py-4 text-left">Item Code</th>
                    <th class="px-3 py-4 text-left">Item Name</th>
                    <th class="px-3 py-4 text-center">Type</th>
                    <th class="px-3 py-4 text-center">Base UOM</th>
                    <th class="px-3 py-4 text-right">Quantity</th>
                    <th class="px-3 py-4 text-left">Valuation Method</th>
                    <th class="px-3 py-4 text-right">Unit Cost</th>
                    <th class="px-3 py-4 text-right">Total Cost</th>
                    <th class="px-3 py-4 text-right">Qty Before</th>
                    <th class="px-3 py-4 text-right">Qty After</th>
                    <th class="px-3 py-4 text-right">Avg Cost Before</th>
                    <th class="px-3 py-4 text-right">Avg Cost After</th>
                    <th class="px-3 py-4 text-left">Remarks</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                @forelse ($items as $index => $item)
                    @php
                        $isIncrease = $item->adjustment_type === 'INCREASE';
                    @endphp

                    <tr class="{{ $loop->even ? 'bg-gray-50 dark:bg-gray-800/50' : 'bg-white dark:bg-gray-900' }} align-top hover:bg-blue-50/50 dark:hover:bg-gray-800">

                        <td class="px-3 py-4 text-center text-gray-500">
                            {{ $index + 1 }}
                        </td>

                        <td class="break-words px-3 py-4 font-semibold text-gray-800 dark:text-gray-200">
                            {{ $item->item?->item_code ?? '-' }}
                        </td>

                        <td class="break-words px-3 py-4 font-semibold leading-relaxed text-gray-900 dark:text-white">
                            {{ $item->item?->item_name ?? '-' }}
                        </td>

                        <td class="px-3 py-4 text-center">
                            <span
                                class="inline-flex rounded-md px-2 py-1 text-[10px] font-bold"
                                style="{{ $isIncrease
                                    ? 'background-color:#D1FAE5;color:#047857;'
                                    : 'background-color:#FFE4E6;color:#BE123C;' }}"
                            >
                                {{ $isIncrease ? 'INCREASE' : 'DECREASE' }}
                            </span>
                        </td>

                        <td class="px-3 py-4 text-center font-medium text-gray-600 dark:text-gray-300">
                            {{ $item->uom?->uom_code ?? '-' }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right font-bold tabular-nums text-gray-900 dark:text-white">
                            {{ $formatQty($item->quantity) }}
                        </td>

                        <td class="break-words px-3 py-4 leading-relaxed text-gray-600 dark:text-gray-300">
                            {{ $valuationLabels[$item->valuation_method] ?? $item->valuation_method ?? '-' }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right tabular-nums text-gray-700 dark:text-gray-200">
                            {{ $formatMoney($item->unit_cost) }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right font-bold tabular-nums text-gray-900 dark:text-white">
                            {{ $formatMoney($item->total_cost) }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right tabular-nums text-gray-600 dark:text-gray-300">
                            {{ $formatQty($item->qty_before) }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right font-semibold tabular-nums text-gray-900 dark:text-white">
                            {{ $formatQty($item->qty_after) }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right tabular-nums text-gray-600 dark:text-gray-300">
                            {{ $formatMoney($item->avg_cost_before) }}
                        </td>

                        <td class="whitespace-nowrap px-3 py-4 text-right font-semibold tabular-nums text-gray-900 dark:text-white">
                            {{ $formatMoney($item->avg_cost_after) }}
                        </td>

                        <td class="break-words px-3 py-4 leading-relaxed text-gray-600 dark:text-gray-300">
                            {{ $item->remarks ?: '-' }}
                        </td>

                    </tr>

                @empty
                    <tr>
                        <td colspan="14" class="px-6 py-12 text-center text-sm text-gray-500">
                            No Inventory Adjustment items available.
                        </td>
                    </tr>
                @endforelse

            </tbody>
        </table>
    </div>

    {{-- SUMMARY --}}
    <div class="flex flex-wrap items-center gap-x-8 gap-y-4 border-t border-gray-200 bg-gray-50 px-5 py-4 text-xs dark:border-gray-700 dark:bg-gray-800">

        <div>
            <span class="text-gray-500 dark:text-gray-400">Total Lines</span>
            <div class="mt-1 font-bold text-gray-900 dark:text-white">
                {{ $summary['lines'] }}
            </div>
        </div>

        <div>
            <span class="text-gray-500 dark:text-gray-400">Increase Items</span>
            <div class="mt-1 font-bold text-emerald-600">
                {{ $summary['increase'] }}
            </div>
        </div>

        <div>
            <span class="text-gray-500 dark:text-gray-400">Decrease Items</span>
            <div class="mt-1 font-bold text-rose-600">
                {{ $summary['decrease'] }}
            </div>
        </div>

        <div>
            <span class="text-gray-500 dark:text-gray-400">Total Increase Qty</span>
            <div class="mt-1 font-bold tabular-nums text-emerald-600">
                {{ $formatQty($summary['increase_qty']) }}
            </div>
        </div>

        <div>
            <span class="text-gray-500 dark:text-gray-400">Total Decrease Qty</span>
            <div class="mt-1 font-bold tabular-nums text-rose-600">
                {{ $formatQty($summary['decrease_qty']) }}
            </div>
        </div>

        <div class="ml-auto">
            <span class="text-gray-500 dark:text-gray-400">Gross Adjustment Value</span>
            <div class="mt-1 text-base font-extrabold tabular-nums text-gray-950 dark:text-white">
                {{ $formatMoney($summary['total_cost']) }}
            </div>
        </div>

    </div>
</div>
