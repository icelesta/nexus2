@php
    $items = $record?->items ?? collect();

    $items->loadMissing([
        'item',
        'uom',
    ]);

    $formatQty = static function ($value): string {
        return rtrim(
            rtrim(number_format((float) $value, 4, '.', ','), '0'),
            '.'
        );
    };

    $summary = [
        'total_lines' => $items->count(),
        'total_requested' => $items->sum(fn ($item): float => (float) $item->request_qty),
        'total_issued' => $items->sum(fn ($item): float => (float) $item->issued_qty),
        'total_outstanding' => $items->sum(
            fn ($item): float => (float) $item->request_qty - (float) $item->issued_qty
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
                        <th class="w-32 px-4 py-3 text-right">Available Snapshot</th>
                        <th class="w-28 px-4 py-3 text-right">Requested Qty</th>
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
                                {{ $formatQty($item->available_qty_snapshot) }}
                            </td>
                            <td class="px-4 py-3 text-right align-middle font-medium tabular-nums">
                                {{ $formatQty($item->request_qty) }}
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
                            <td colspan="9" class="px-6 py-10 text-center text-gray-500">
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
        </div>
    </div>
</div>