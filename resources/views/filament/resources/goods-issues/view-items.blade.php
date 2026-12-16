@php
    $items = $record->items()
        ->with([
            'item',
            'uom',
            'storeRequestItem',
        ])
        ->orderBy('id')
        ->get();

    $formatQuantity = static function ($value): string {
        $formatted = number_format((float) $value, 4, '.', '');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    };
@endphp

<x-filament::section>
    <x-slot name="heading">
        Goods Issue Items
    </x-slot>

    <x-slot name="description">
        Read-only details of items issued from the source Store Request.
    </x-slot>

    <div class="overflow-x-auto">
        <table class="w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-100 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">No</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Item Code</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Item Name</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">UOM</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">Request Qty</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">SR Issued Qty (Current)</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">Issue Qty</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Remarks</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($items as $index => $item)
                    @php
                        $srItem = $item->storeRequestItem;
                    @endphp

                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $index + 1 }}</td>

                        <td class="px-4 py-3 text-sm font-medium">
                            {{ $item->item?->item_code ?? '-' }}
                        </td>

                        <td class="px-4 py-3 text-sm">
                            {{ $item->item?->item_name ?? '-' }}
                        </td>

                        <td class="px-4 py-3 text-sm">
                            {{ $item->uom?->uom_code ?? $item->uom?->uom_name ?? '-' }}
                        </td>

                        <td class="px-4 py-3 text-sm text-right tabular-nums">
                            {{ $formatQuantity($srItem?->request_qty ?? 0) }}
                        </td>

                        <td class="px-4 py-3 text-sm text-right tabular-nums">
                            {{ $formatQuantity($srItem?->issued_qty ?? 0) }}
                        </td>

                        <td class="px-4 py-3 text-sm text-right font-semibold tabular-nums">
                            {{ $formatQuantity($item->issue_qty) }}
                        </td>

                        <td class="px-4 py-3 text-sm">
                            {{ $item->remarks ?: '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500">
                            No Goods Issue items found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>