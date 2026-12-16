@php
    $items = $record?->items ?? collect();

    $items->loadMissing([
        'item',
        'uom',
        'allocationJournalCoa',
    ]);

    $formatQty = static function ($value): string {
        return rtrim(
            rtrim(number_format((float) $value, 4, '.', ','), '0'),
            '.'
        );
    };

    $formatMoney = static function ($value): string {
        return $value !== null
            ? number_format((float) $value, 2, ',', '.')
            : '0,00';
    };

    $summary = [
        'total_lines' => $items->count(),
        'total_requested' => $items->sum(fn ($item): float => (float) $item->request_qty),
        'total_issued' => $items->sum(fn ($item): float => (float) $item->issued_qty),
        'total_outstanding' => $items->sum(
            fn ($item): float => (float) $item->request_qty - (float) $item->issued_qty
        ),
        'total_amount' => $items->sum(
            fn ($item): float => (float) ($item->total_amount ?? 0)
        ),
    ];
@endphp

<div class="space-y-6">
    <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="border-b bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <tr>
                        <th class="w-10 px-4 py-3 text-center">#</th>
                        <th class="w-32 px-4 py-3 text-left">Item Code</th>
                        <th class="w-56 px-4 py-3 text-left">Item Name</th>
                        <th class="w-64 px-4 py-3 text-left">Item Remark</th>
                        <th class="w-20 px-4 py-3 text-center">UOM</th>
                        <th class="w-32 px-4 py-3 text-right">Qty On Hand</th>
                        <th class="w-32 px-4 py-3 text-right">Available Snapshot</th>
                        <th class="w-28 px-4 py-3 text-right">Requested Qty</th>
                        <th class="w-36 px-4 py-3 text-right">Item Price (IDR)</th>
                        <th class="w-36 px-4 py-3 text-right">Total Amount (IDR)</th>
                        <th class="w-64 px-4 py-3 text-left">Allocation Journal (COA)</th>
                        <th class="w-28 px-4 py-3 text-right">Issued Qty</th>
                        <th class="w-32 px-4 py-3 text-right">Outstanding Qty</th>
                    </tr>
                </thead>

                <tbody class="bg-white dark:bg-gray-900">
                    @forelse($items as $index => $item)
                        @php
                            $outstanding = (float) $item->request_qty - (float) $item->issued_qty;
                        @endphp

                        <tr class="{{ $loop->even ? 'bg-gray-50 dark:bg-gray-800/40' : 'bg-white dark:bg-gray-900' }}">
                            <td class="px-4 py-3 text-center align-middle">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 align-middle">{{ $item->item?->item_code ?? '-' }}</td>
                            <td class="px-4 py-3 align-middle font-medium">{{ $item->item?->item_name ?? '-' }}</td>
                            <td class="px-4 py-3 align-middle">{{ $item->remarks ?: '-' }}</td>
                            <td class="px-4 py-3 text-center align-middle">
                                {{ $item->uom?->uom_code ?? $item->uom?->uom_name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-right align-middle tabular-nums">
                                {{ $formatQty($item->qty_on_hand_snapshot) }}
                            </td>
                            <td class="px-4 py-3 text-right align-middle tabular-nums">
                                {{ $formatQty($item->available_qty_snapshot) }}
                            </td>
                            <td class="px-4 py-3 text-right align-middle font-medium tabular-nums">
                                {{ $formatQty($item->request_qty) }}
                            </td>

                            <td class="px-4 py-3 text-right align-middle font-semibold tabular-nums text-gray-900 dark:text-white">
                                {{ $formatMoney($item->average_price_snapshot) }}
                            </td>

                            <td class="px-4 py-3 text-right align-middle font-bold tabular-nums text-gray-950 dark:text-white">
                                {{ $formatMoney($item->total_amount) }}
                            </td>

                            <td class="px-4 py-3 align-middle">
                                @if ($item->allocationJournalCoa)
                                    <span class="font-medium">
                                        {{ $item->allocationJournalCoa->account_code }}
                                        -
                                        {{ $item->allocationJournalCoa->account_name }}
                                    </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right align-middle tabular-nums">
                                {{ $formatQty($item->issued_qty) }}
                            </td>
                            <td class="px-4 py-3 text-right align-middle font-semibold tabular-nums">
                                {{ $formatQty($outstanding) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-6 py-10 text-center text-gray-500">
                                No Store Request items.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 bg-gray-50 px-5 py-4 text-sm dark:border-gray-700 dark:bg-gray-800">
            <div><strong>Total Lines:</strong> {{ $summary['total_lines'] }}</div>
            <div><strong>Total Requested:</strong> {{ $formatQty($summary['total_requested']) }}</div>
            <div><strong>Total Issued:</strong> {{ $formatQty($summary['total_issued']) }}</div>
            <div>
                <strong>Total Outstanding:</strong>
                <span class="font-semibold text-primary-600 dark:text-primary-400">
                    {{ $formatQty($summary['total_outstanding']) }}
                </span>
            </div>

            <div>
                <strong>Total Amount:</strong>
                <span class="font-bold text-gray-950 dark:text-white tabular-nums">
                    IDR {{ $formatMoney($summary['total_amount']) }}
                </span>
            </div>
        </div>
    </div>
</div>