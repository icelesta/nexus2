<div class="space-y-4">
    @if (! $warehouseSelected)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm font-medium text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
            <div class="flex items-center gap-2">
                <x-heroicon-o-exclamation-triangle class="h-5 w-5" />
                Please select a Warehouse before selecting inventory items.
            </div>
        </div>
    @else

        {{-- Inventory Summary --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 shadow-sm dark:border-gray-700">
            <div class="bg-gradient-to-r from-slate-900 via-blue-900 to-indigo-900 px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-cube class="h-5 w-5 text-blue-300" />
                            <h3 class="text-base font-bold tracking-wide text-white">
                                Inventory Selection
                            </h3>
                        </div>
                        <p class="mt-1 text-xs text-blue-100">
                            Select an active inventory item from the designated warehouse.
                        </p>
                    </div>

                    <span class="rounded-full border border-emerald-400/40 bg-emerald-400/15 px-3 py-1 text-xs font-semibold tracking-wide text-emerald-200">
                        ACTIVE INVENTORY
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 px-4 py-3 dark:bg-gray-800">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-rectangle-stack class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                    <span class="text-sm font-semibold text-slate-700 dark:text-gray-200">
                        Inventory Items
                    </span>
                </div>

                <span class="rounded-lg bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                    {{ number_format($items->total()) }} Items
                </span>
            </div>
        </div>

        {{-- Search --}}
        <div class="relative">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-blue-500" />

            <input
                type="text"
                wire:model.live.debounce.400ms="mountedActions.{{ $action->getNestingIndex() }}.data.search"
                wire:change="$set('mountedActions.{{ $action->getNestingIndex() }}.data.page', 1)"
                placeholder="Search by Item Code or Item Name..."
                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
            >
        </div>

        {{-- Inventory Table --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 shadow-sm dark:border-gray-700">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1400px] text-sm">
                    <thead class="bg-gradient-to-r from-slate-800 to-blue-900">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-white">
                            <th class="w-14 px-3 py-4 text-center">Select</th>
                            <th class="px-3 py-4">Item Code</th>
                            <th class="px-3 py-4">Item Name</th>
                            <th class="px-3 py-4">Warehouse</th>
                            <th class="px-3 py-4">Item Group</th>
                            <th class="px-3 py-4">UOM</th>
                            <th class="px-3 py-4 text-right">In Stock</th>
                            <th class="px-3 py-4 text-right">Available Stock</th>
                            <th class="px-3 py-4 text-right">Average Price (IDR)</th>
                            <th class="px-3 py-4 text-right">Last Buying</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200 dark:divide-gray-700">
                        @forelse ($items as $stock)
                            <tr class="group bg-white transition-colors hover:bg-blue-50/80 dark:bg-gray-900 dark:hover:bg-blue-950/30">

                                <td class="px-3 py-4 text-center">
                                    <input
                                        type="radio"
                                        name="selected_inventory_item"
                                        value="{{ $stock->item_id }}"
                                        wire:model="mountedActions.{{ $action->getNestingIndex() }}.data.selected_item_id"
                                        class="h-4 w-4 border-slate-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                    >
                                </td>

                                <td class="whitespace-nowrap px-3 py-4">
                                    <span class="inline-flex rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-800 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200">
                                        {{ $stock->item?->item_code ?? '-' }}
                                    </span>
                                </td>

                                <td class="px-3 py-4 font-semibold text-slate-800 dark:text-gray-100">
                                    {{ $stock->item?->item_name ?? '-' }}
                                </td>

                                <td class="px-3 py-4">
                                    <span class="inline-flex rounded-md bg-violet-50 px-2 py-1 text-xs font-medium text-violet-800 dark:bg-violet-950 dark:text-violet-200">
                                        {{ $stock->warehouse?->warehouse_name ?? '-' }}
                                    </span>
                                </td>

                                <td class="px-3 py-4">
                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $stock->item?->category?->display_name ?? '-' }}
                                    </span>
                                </td>

                                <td class="px-3 py-4">
                                    <span class="font-semibold text-slate-600 dark:text-gray-300">
                                        {{ $stock->item?->baseUom?->uom_name ?? '-' }}
                                    </span>
                                </td>

                                <td class="px-3 py-4 text-right tabular-nums">
                                    <span class="font-semibold text-slate-800 dark:text-gray-200">
                                        {{ rtrim(rtrim(number_format((float) $stock->qty_on_hand, 4, '.', ','), '0'), '.') }}
                                    </span>
                                </td>

                                <td class="px-3 py-4 text-right tabular-nums">
                                    @if ((float) $stock->qty_available > 0)
                                        <span class="inline-flex min-w-12 justify-center rounded-md bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                            {{ rtrim(rtrim(number_format((float) $stock->qty_available, 4, '.', ','), '0'), '.') }}
                                        </span>
                                    @else
                                        <span class="inline-flex min-w-12 justify-center rounded-md bg-amber-50 px-2.5 py-1 font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                            0
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-4 text-right font-medium tabular-nums text-slate-700 dark:text-gray-300">
                                    {{ number_format((float) $stock->average_price_idr, 2) }}
                                </td>

                                <td class="whitespace-nowrap px-3 py-4 text-right font-medium tabular-nums text-slate-600 dark:text-gray-400">
                                    @if ($stock->last_buying_price !== null)
                                        <span class="text-xs text-slate-400">
                                            {{ $stock->last_buying_currency ?? '' }}
                                        </span>
                                        {{ number_format((float) $stock->last_buying_price, 2) }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-12 text-center">
                                    <x-heroicon-o-magnifying-glass class="mx-auto h-9 w-9 text-slate-300" />
                                    <p class="mt-2 text-sm font-semibold text-slate-600 dark:text-gray-300">
                                        No inventory items found
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Try another Item Code or Item Name.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-800">

            <div class="flex items-center gap-2 text-sm text-slate-600 dark:text-gray-300">
                <span class="font-medium">Rows per page</span>

                <select
                    wire:model.live="mountedActions.{{ $action->getNestingIndex() }}.data.per_page"
                    wire:change="$set('mountedActions.{{ $action->getNestingIndex() }}.data.page', 1)"
                    class="rounded-lg border-slate-300 bg-white py-1.5 text-sm font-semibold text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
                >
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="ALL">ALL</option>
                </select>
            </div>

            <div class="flex items-center gap-2 text-sm">
                <span class="mr-2 font-medium text-slate-600 dark:text-gray-300">
                    Page {{ $items->currentPage() }} of {{ $items->lastPage() }}
                </span>

                <button
                    type="button"
                    wire:click="$set('mountedActions.{{ $action->getNestingIndex() }}.data.page', {{ max(1, $items->currentPage() - 1) }})"
                    @disabled($items->onFirstPage())
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-300"
                >
                    Previous
                </button>

                <button
                    type="button"
                    wire:click="$set('mountedActions.{{ $action->getNestingIndex() }}.data.page', {{ min($items->lastPage(), $items->currentPage() + 1) }})"
                    @disabled(! $items->hasMorePages())
                    class="rounded-lg border border-blue-600 bg-blue-600 px-3 py-2 font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Next
                </button>
            </div>
        </div>
    @endif
</div>