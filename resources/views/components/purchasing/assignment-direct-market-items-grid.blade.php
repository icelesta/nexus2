<div>

<style>
    .adm-items-card {
        width:100%;
        overflow:hidden;
        border:1px solid #DCE3ED;
        border-radius:12px;
        background:#FFFFFF;
        box-shadow:0 2px 6px rgba(15,42,85,.07);
    }

    .adm-items-header {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:16px;
        flex-wrap:wrap;
        min-height:50px;
        padding:8px 16px;
        background:linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    .adm-items-heading {
        display:flex;
        align-items:center;
        gap:12px;
        min-width:0;
    }

    .adm-items-icon {
        display:flex;
        align-items:center;
        justify-content:center;
        width:38px;
        height:38px;
        flex:0 0 38px;
        border:1px solid rgba(255,255,255,.25);
        border-radius:9px;
        background:rgba(255,255,255,.10);
        color:#FFFFFF;
    }

    .adm-items-title {
        color:#FFFFFF;
        font-size:15px;
        font-weight:800;
        line-height:1.4;
    }

    .adm-items-subtitle {
        margin-top:2px;
        color:#DBEAFE;
        font-size:11px;
        line-height:1.4;
    }

    .adm-items-limit {
        color:#DC2626;
        font-size:12px;
        font-weight:900;
        text-align:right;
    }

    .adm-items-limit-description {
        margin-top:2px;
        color:#DBEAFE;
        font-size:10px;
        text-align:right;
    }

    .adm-items-actions {
        display:flex;
        flex-wrap:wrap;
        gap:8px;
        padding:12px 14px;
        border-bottom:1px solid #E5EAF1;
        background:#FFFFFF;
    }

    .adm-items-table-scroll {
        width:100%;
        overflow-x:auto;
        overflow-y:auto;
        max-height:500px;
        -webkit-overflow-scrolling:touch;
    }

    .adm-items-table {
        width:max-content;
        min-width:100%;
        border-collapse:separate;
        border-spacing:0;
        table-layout:auto;
        font-size:11px;
    }

    .adm-items-table thead th {
        position:sticky;
        top:0;
        z-index:30;
        padding:9px 10px;
        background:#173F7C;
        color:#FFFFFF;
        border-right:1px solid rgba(255,255,255,.12);
        border-bottom:1px solid #DCE3ED;
        font-size:10px;
        font-weight:800;
        text-transform:uppercase;
        letter-spacing:.025em;
        text-align:left;
        white-space:nowrap;
    }

    .adm-items-table thead th:last-child {
        border-right:0;
    }

    .adm-items-table tbody td {
        padding:8px 10px;
        border-right:1px solid #E5EAF1;
        border-bottom:1px solid #E5EAF1;
        color:#263449;
        font-size:11px;
        vertical-align:middle;
    }

    .adm-items-table tbody tr:nth-child(even) {
        background:#F3F6FA;
    }

    .adm-items-table tbody tr:nth-child(odd) {
        background:#FFFFFF;
    }

    .adm-items-table tbody tr:hover {
        background:#EAF1FB;
    }

    .adm-items-code {
        display:inline-flex;
        align-items:center;
        padding:3px 7px;
        border:1px solid #BFDBFE;
        border-radius:5px;
        background:#EFF6FF;
        color:#1D4ED8;
        font-size:10px;
        font-weight:800;
        white-space:nowrap;
    }

    .adm-items-summary {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
        padding:11px 16px;
        border-top:1px solid #DCE3ED;
        background:#F5F7FB;
        color:#17345F;
        font-size:11px;
    }

    .adm-items-summary-values {
        display:flex;
        align-items:center;
        justify-content:flex-end;
        gap:20px;
        flex-wrap:wrap;
    }

    .adm-items-summary strong {
        color:#173F7C;
        font-weight:800;
    }

    @media(max-width:767px) {
        .adm-items-header {
            align-items:flex-start;
        }

        .adm-items-limit,
        .adm-items-limit-description {
            text-align:left;
        }

        .adm-items-summary-values {
            justify-content:flex-start;
            gap:12px;
        }
    }
</style>

    <div class="adm-items-card">

        {{-- ASSIGNMENT ITEMS HEADER --}}
        <div class="adm-items-header">

            <div class="adm-items-heading">

                <div class="adm-items-icon">
                    <x-heroicon-o-cube
                        style="width:25px;height:25px;color:#FFFFFF;"
                    />
                </div>

                <div>
                    <div class="adm-items-title">
                        Assignment Items
                    </div>

                    <div class="adm-items-subtitle">
                        Requested items and current commercial assignment from Assignment Direct Market.
                    </div>
                </div>

            </div>

            <div>
                @if ($this->getAdmLimitAmount() !== null)

                    <div class="adm-items-limit">
                        LIMIT AMOUNT ADM:
                        Rp. {{ number_format($this->getAdmLimitAmount(), 2, ',', '.') }}
                    </div>

                @else

                    <div class="adm-items-limit">
                        LIMIT AMOUNT ADM NOT CONFIGURED
                    </div>

                @endif

                <div class="adm-items-limit-description">
                    Maximum Assignment Direct Market amount.
                </div>
            </div>

        </div>

        @if ($this->canEdit)
            <div class="adm-items-actions">

                {{-- SPLIT DM --}}
                <div class="space-y-2">
                    <x-filament::button
                        color="info"
                        icon="heroicon-o-arrows-right-left"
                        size="lg"
                        class="justify-center rounded-lg font-bold shadow-sm"
                        wire:click="$dispatch('assignment-direct-market-items-split-requested')"
                        wire:confirm="Selected items will be moved into a new Direct Market and Assignment Direct Market. The original ADM must retain at least one item. Continue?"
                        wire:loading.attr="disabled"
                        :disabled="count($splitSelectedItems) < 1 || $editingRow !== null"
                    >
                        Split DM (Items)
                        <span class="ml-1 text-xs opacity-90">
                            — {{ count($splitSelectedItems) }}
                        </span>
                    </x-filament::button>
                </div>

                {{-- SPLIT QTY --}}
                <div class="space-y-2">
                    <x-filament::button
                        color="success"
                        icon="heroicon-o-scissors"
                        size="lg"
                        class="justify-center rounded-lg font-bold shadow-sm"
                        wire:click="openSplitQtyModal"
                        wire:loading.attr="disabled"
                        :disabled="count($splitSelectedItems) !== 1 || $editingRow !== null"
                    >
                        Split QTY
                        <span class="ml-1 text-xs opacity-90">
                            — {{ count($splitSelectedItems) }}
                        </span>
                    </x-filament::button>
                </div>

            </div>
        @endif

        <div
            wire:loading.class="opacity-60"
            style="width:100%;"
        >

            <div class="adm-items-table-scroll">

                <table
                    class="adm-items-table"
                >

                    <thead
                        class="
                            sticky
                            top-0
                            z-30
                            bg-gray-100
                            shadow-sm
                        "
                    >

                        <tr
                            class="
                                border-b
                                text-[11px]
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >

                        @if ($this->canEdit)
                            <th class="border-b bg-gray-100 px-2 py-2 text-center">
                                Select
                            </th>
                        @endif

                            <th class="border-b bg-gray-100 px-2 py-2">
                                #
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2">
                                Item Code
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2">
                                Item Name
                            </th>

                            {{-- DESCRIPTION --}}
                            <th class="border-b bg-gray-100 px-2 py-2">
                                Description
                            </th>

                            {{-- JOURNAL (COA) --}}
                            <th class="border-b bg-gray-100 px-2 py-2">
                                Journal (COA)
                            </th>

                            {{-- UOM --}}
                            <th class="border-b bg-gray-100 px-2 py-2">
                                UOM
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2 text-center">
                                Requested Qty
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2 text-center">
                                Assigned Qty
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2">
                                Supplier
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2 text-right">
                                Unit Price
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2 text-right">
                                Disc %
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2 text-right">
                                Disc Amt
                            </th>

                            <th class="border-b bg-gray-100 px-2 py-2 text-right">
                                Amount
                            </th>

                            @if ($this->canEdit)

                            <th class="border-b bg-gray-100 px-2 py-2 text-center">
                                    Action
                            </th>

                            @endif

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($items as $item)

                            <tr
                                wire:key="assignment-direct-market-item-{{ $item->id }}"
                                class="transition-colors hover:bg-gray-50"
                            >

                            @if ($this->canEdit)

                                <td class="border px-2 py-1 text-center">
                                    <input
                                        type="checkbox"
                                        wire:model.live="splitSelectedItems"
                                        value="{{ $item->id }}"
                                        @disabled($editingRow !== null)
                                        class="rounded border-gray-300 text-success-600 shadow-sm"
                                    >
                                </td>

                            @endif

                                <td class="border px-2 py-1 text-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="border px-2 py-1.5">
                                    <span class="adm-items-code">
                                        {{ $item->item_code ?? $item->item?->item_code ?? '-' }}
                                    </span>
                                </td>

                                <td class="border px-2 py-1.5">
                                    {{ $item->item_name ?? $item->item?->item_name ?? '-' }}
                                </td>

                                <td class="border px-2 py-1.5">
                                    {{ $item->item_description ?? '-' }}
                                </td>

                                {{-- JOURNAL (COA) --}}
                                <td class="border px-2 py-1.5">
                                    {{ $item->directMarketItem?->allocationJournal?->display_name ?? '-' }}
                                </td>

                                <td class="border px-2 py-1.5 text-center">
                                    {{ $item->uom_name ?? $item->uom?->uom_name ?? '-' }}
                                </td>

                                <td class="border px-2 py-1.5 text-center">
                                    {{ number_format((float) $item->requested_qty, 2) }}
                                </td>

                                <td class="border px-2 py-1.5 text-center">

                                    @if (
                                        $this->canEdit
                                        && $editingRow === $item->id
                                    )

                                        <input
                                            type="number"
                                            step="0.0001"
                                            min="0"
                                            max="{{ $item->requested_qty }}"
                                            inputmode="decimal"
                                            onkeydown="return !['e', 'E', '+', '-'].includes(event.key)"
                                            wire:model="assignedQty.{{ $item->id }}"
                                            class="
                                                w-20
                                                rounded-md
                                                border-gray-300
                                                text-center
                                                text-xs
                                                py-1
                                            "
                                        >

                                    @else

                                        {{ number_format((float) $item->assigned_qty, 2) }}

                                    @endif

                                </td>

                                <td class="border px-2 py-1.5 overflow-visible">

                                    @if ($this->canEdit && $editingRow === $item->id)

                                        <div
                                            class="relative w-full min-w-0"
                                            x-data="{
                                                open: false,
                                                search: '',
                                                selectedId: @js((string) ($selectedSupplier[$item->id] ?? '')),

                                                suppliers: @js(
                                                    $suppliers->map(fn ($supplier) => [
                                                        'id' => (string) $supplier->id,
                                                        'name' => $supplier->supplier_name,
                                                    ])->values()
                                                ),

                                                get filteredSuppliers() {
                                                    const term = this.search.toLowerCase().trim();

                                                    return this.suppliers.filter(supplier =>
                                                        (supplier.name ?? '').toLowerCase().includes(term)
                                                    );
                                                },

                                                get selectedName() {
                                                    return this.suppliers.find(
                                                        supplier => supplier.id === this.selectedId
                                                    )?.name ?? '';
                                                },

                                                closeDropdown() {
                                                    this.open = false;
                                                    this.search = '';
                                                },

                                                positionPanel() {
                                                    const trigger = this.$refs.trigger;
                                                    const panel = this.$refs.panel;

                                                    if (!trigger || !panel) return;

                                                    const rect = trigger.getBoundingClientRect();

                                                    const viewportWidth = window.innerWidth;
                                                    const viewportHeight = window.innerHeight;

                                                    const margin = 12;
                                                    const gap = 6;

                                                    const width = Math.min(320, viewportWidth - (margin * 2));

                                                    panel.style.width = `${width}px`;
                                                    panel.style.maxHeight = `${viewportHeight - (margin * 2)}px`;
                                                    panel.style.zIndex = '99999';

                                                    const list = panel.querySelector('[data-supplier-list]');

                                                    if (list) {
                                                        list.style.maxHeight = `${Math.max(
                                                            120,
                                                            Math.min(360, viewportHeight - 180)
                                                        )}px`;
                                                    }

                                                    const panelHeight = panel.getBoundingClientRect().height;

                                                    const left = Math.max(
                                                        margin,
                                                        Math.min(
                                                            rect.left,
                                                            viewportWidth - width - margin
                                                        )
                                                    );

                                                    const spaceBelow = viewportHeight - rect.bottom - margin;
                                                    const spaceAbove = rect.top - margin;

                                                    let top;

                                                    if (
                                                        spaceBelow < panelHeight + gap &&
                                                        spaceAbove > spaceBelow
                                                    ) {
                                                        top = Math.max(
                                                            margin,
                                                            rect.top - panelHeight - gap
                                                        );
                                                    } else {
                                                        top = rect.bottom + gap;
                                                    }

                                                    panel.style.left = `${left}px`;
                                                    panel.style.top = `${top}px`;
                                                },

                                                openDropdown() {
                                                    this.open = true;
                                                    this.search = '';

                                                    this.$nextTick(() => {
                                                        this.positionPanel();

                                                        this.$nextTick(() => {
                                                            this.$refs.supplierSearch?.focus();
                                                        });
                                                    });
                                                },

                                                selectSupplier(supplier) {
                                                    this.selectedId = supplier.id;

                                                    $wire.set(
                                                        'selectedSupplier.{{ $item->id }}',
                                                        supplier.id
                                                    );

                                                    this.closeDropdown();
                                                },

                                                clearSupplier() {
                                                    this.selectedId = '';

                                                    $wire.set(
                                                        'selectedSupplier.{{ $item->id }}',
                                                        ''
                                                    );

                                                    this.closeDropdown();
                                                }
                                            }"

                                            @click.window="
                                                if (
                                                    open &&
                                                    !$refs.trigger?.contains($event.target) &&
                                                    !$refs.panel?.contains($event.target)
                                                ) {
                                                    closeDropdown();
                                                }
                                            "

                                            @keydown.escape.window="closeDropdown()"
                                            @scroll.window="closeDropdown()"
                                            @resize.window="closeDropdown()"
                                        >

                                            {{-- SUPPLIER TRIGGER --}}

                                            <button
                                                x-ref="trigger"
                                                type="button"
                                                @click="open ? closeDropdown() : openDropdown()"
                                                class="flex w-full min-w-0 items-center justify-between gap-2 rounded-md border border-gray-300 bg-white px-2 py-2 text-xs shadow-sm transition hover:border-green-500 focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-500/20"
                                            >

                                                <span
                                                    class="min-w-0 truncate text-left"
                                                    :class="selectedName
                                                        ? 'text-gray-800'
                                                        : 'text-gray-400'"
                                                    x-text="selectedName || '-- Select Supplier --'"
                                                ></span>

                                                <svg
                                                    class="h-4 w-4 shrink-0 text-gray-500 transition-transform"
                                                    :class="open ? 'rotate-180' : ''"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="m19 9-7 7-7-7"
                                                    />
                                                </svg>

                                            </button>

                                            {{-- TELEPORTED SUPPLIER PANEL --}}

                                            <template x-teleport="body">

                                                <div
                                                    x-ref="panel"
                                                    x-cloak
                                                    x-show="open"
                                                    x-transition
                                                    @click.stop
                                                    style="display: none; position: fixed; z-index: 99999;"
                                                    class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl"
                                                >

                                                    {{-- SEARCH --}}

                                                    <div class="border-b border-gray-100 bg-gray-50 p-3">

                                                        <div class="relative">

                                                            <svg
                                                                class="absolute left-3 top-2.5 h-4 w-4 text-gray-400"
                                                                xmlns="http://www.w3.org/2000/svg"
                                                                fill="none"
                                                                viewBox="0 0 24 24"
                                                                stroke="currentColor"
                                                            >
                                                                <circle
                                                                    cx="11"
                                                                    cy="11"
                                                                    r="7"
                                                                    stroke-width="2"
                                                                />
                                                                <path
                                                                    d="m20 20-4-4"
                                                                    stroke-width="2"
                                                                />
                                                            </svg>

                                                            <input
                                                                x-ref="supplierSearch"
                                                                type="text"
                                                                x-model="search"
                                                                @click.stop
                                                                placeholder="Search supplier..."
                                                                class="w-full rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-xs focus:border-green-500 focus:ring-green-500"
                                                            >

                                                        </div>

                                                    </div>

                                                    {{-- SUPPLIER LIST --}}

                                                    <div
                                                        data-supplier-list
                                                        class="overflow-y-auto overscroll-contain p-2"
                                                        style="max-height: 360px;"
                                                    >

                                                        {{-- CLEAR SELECTION --}}

                                                        <button
                                                            type="button"
                                                            @click="clearSupplier()"
                                                            class="flex min-h-[36px] w-full items-center rounded-lg px-3 py-2 text-left text-xs text-gray-500 transition hover:bg-gray-50"
                                                        >
                                                            -- Select Supplier --
                                                        </button>

                                                        {{-- SUPPLIER OPTIONS --}}

                                                        <template
                                                            x-for="supplier in filteredSuppliers"
                                                            :key="supplier.id"
                                                        >

                                                            <button
                                                                type="button"
                                                                @click="selectSupplier(supplier)"
                                                                class="flex min-h-[36px] w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left text-xs transition hover:bg-green-50"
                                                                :class="selectedId === supplier.id
                                                                    ? 'bg-green-50 font-semibold text-green-700'
                                                                    : 'text-gray-700'"
                                                            >

                                                                <span
                                                                    class="min-w-0 truncate"
                                                                    x-text="supplier.name"
                                                                ></span>

                                                                <svg
                                                                    x-show="selectedId === supplier.id"
                                                                    class="h-4 w-4 shrink-0 text-green-600"
                                                                    xmlns="http://www.w3.org/2000/svg"
                                                                    fill="none"
                                                                    viewBox="0 0 24 24"
                                                                    stroke="currentColor"
                                                                >
                                                                    <path
                                                                        stroke-linecap="round"
                                                                        stroke-linejoin="round"
                                                                        stroke-width="2"
                                                                        d="m5 12 4 4L19 6"
                                                                    />
                                                                </svg>

                                                            </button>

                                                        </template>

                                                        {{-- EMPTY RESULT --}}

                                                        <div
                                                            x-show="filteredSuppliers.length === 0"
                                                            class="px-3 py-6 text-center text-xs text-gray-400"
                                                        >
                                                            No supplier found.
                                                        </div>

                                                    </div>

                                                    {{-- FOOTER --}}

                                                    <div class="border-t border-gray-100 bg-gray-50 px-3 py-2">

                                                        <p class="text-[10px] text-gray-500">

                                                            <span x-text="filteredSuppliers.length"></span>
                                                            supplier(s) found

                                                        </p>

                                                    </div>

                                                </div>

                                            </template>

                                        </div>

                                    @else

                                        {{ $item->supplier?->supplier_name ?? '-' }}

                                    @endif

                                </td>


                                <td class="border px-2 py-1.5 text-right">

                                    @if (
                                        $this->canEdit
                                        && $editingRow === $item->id
                                    )

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model="unitPrices.{{ $item->id }}"
                                            class="
                                                w-28
                                                rounded-md
                                                border-gray-300
                                                text-right
                                                text-xs
                                            "
                                        >

                                    @else

                                        Rp {{ number_format((float) $item->unit_price, 2) }}

                                    @endif

                                </td>
                                
                                <td class="border px-2 py-1.5 text-right">

                                    @if (
                                        $this->canEdit
                                        && $editingRow === $item->id
                                    )

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            wire:model="discountPercents.{{ $item->id }}"
                                            class="
                                                w-20
                                                rounded-md
                                                border-gray-300
                                                text-right
                                                text-xs
                                            "
                                        >

                                    @else

                                        {{ number_format((float) $item->discount_percent, 2) }}%

                                    @endif

                                </td>

                                <td class="border px-2 py-1.5 text-right">

                                    @if (
                                        $this->canEdit
                                        && $editingRow === $item->id
                                    )

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model="discountAmounts.{{ $item->id }}"
                                            class="
                                                w-28
                                                rounded-md
                                                border-gray-300
                                                text-right
                                                text-xs
                                            "
                                        >

                                    @else

                                        Rp {{ number_format((float) $item->discount_amount, 2) }}

                                    @endif

                                </td>


                                <td class="border px-2 py-1.5 text-right font-semibold">
                                    @php
                                        $rowAssignedQty = (float) (
                                            $this->assignedQty[$item->id]
                                            ?? $item->assigned_qty
                                            ?? 0
                                        );

                                        $rowUnitPrice = (float) (
                                            $this->unitPrices[$item->id]
                                            ?? $item->unit_price
                                            ?? 0
                                        );

                                        $rowDiscountAmount = (float) (
                                            $this->discountAmounts[$item->id]
                                            ?? $item->discount_amount
                                            ?? 0
                                        );

                                        $rowAmount = max(
                                            0,
                                            ($rowAssignedQty * $rowUnitPrice) - $rowDiscountAmount
                                        );
                                    @endphp

                                    Rp {{ number_format($rowAmount, 2) }}
                                </td>

                                @if ($this->canEdit)

                                    <td class="border px-2 py-1.5 text-center">

                                        @if ($editingRow === $item->id)

                                        <div class="flex justify-center gap-2">

                                            <x-filament::button
                                                color="success"
                                                size="xs"
                                                icon="heroicon-o-check-circle"
                                                wire:click="updateRow({{ $item->id }})"
                                                class="min-w-[92px] justify-center rounded-lg"
                                            >
                                                Update
                                            </x-filament::button>

                                            <x-filament::button
                                                color="primary"
                                                size="xs"
                                                icon="heroicon-o-check-badge"
                                                wire:click="saveAndClose({{ $item->id }})"
                                                class="min-w-[110px] justify-center rounded-lg"
                                            >
                                                Save & Close
                                            </x-filament::button>

                                            <button
                                                type="button"
                                                wire:click="resetPricing({{ $item->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="resetPricing({{ $item->id }})"
                                                class="min-w-[92px] justify-center rounded-lg"
                                            >
                                                <x-heroicon-o-arrow-path class="h-4 w-4" />
                                                Reset
                                            </button>

                                        </div>

                                        @else

                                            <button
                                                type="button"
                                                wire:click="editRow({{ $item->id }})"
                                                class="
                                                    inline-flex
                                                    items-center
                                                    justify-center
                                                    gap-1
                                                    rounded
                                                    px-2
                                                    py-1
                                                    text-xs
                                                    font-medium
                                                    transition-all
                                                    duration-150
                                                    hover:bg-blue-50
                                                "
                                                style="color:#2563eb;"
                                            >

                                                <x-heroicon-o-pencil-square
                                                    class="inline-block w-4 h-4 flex-shrink-0"
                                                    style="display:inline-block;color:#2563eb;"
                                                />

                                                <span>
                                                    Edit
                                                </span>

                                            </button>

                                        @endif

                                    </td>
                                    



                                @endif

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="{{ $this->canEdit ? 15 : 13 }}"
                                    class="border py-20 align-middle"
                                >

                                    <div class="text-center">

                                        <div
                                            class="
                                                mx-auto
                                                flex
                                                h-20
                                                w-20
                                                items-center
                                                justify-center
                                                rounded-full
                                                bg-gray-100
                                            "
                                        >

                                            <x-heroicon-o-clipboard-document-list
                                                class="h-10 w-10 text-gray-400"
                                            />

                                        </div>

                                        <div
                                            class="
                                                mt-5
                                                text-lg
                                                font-semibold
                                                text-gray-900
                                            "
                                        >
                                            No Assignment Items
                                        </div>

                                        <div
                                            class="
                                                mt-2
                                                text-xs
                                                text-gray-500
                                            "
                                        >
                                            No Direct Market item has been assigned to this document yet.
                                        </div>

                                    </div>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- ========================================================= --}}
            {{-- ERP Footer Summary --}}
            {{-- ========================================================= --}}

            <div
                class="
                    border-t
                    border-gray-200
                    bg-gray-50
                "
            >

                <div
                    class="
                        flex
                        items-center
                        justify-between
                        px-5
                        py-3
                        text-xs
                    "
                >

                    <div class="flex items-center gap-8">

                        <div>

                            <span class="text-gray-500">
                                Total Lines :
                            </span>

                            <span style="color:#1d4ed8;font-weight:bold;">
                                {{ $this->totalItems }}
                            </span>

                        </div>

                    </div>

                    <div
                        class="
                            flex
                            items-center
                            gap-8
                            pr-8
                            mr-12
                        "
                    >

                        <div>

                            <span class="text-gray-500">
                                Requested Qty :
                            </span>

                            <span style="color:#1d4ed8;font-weight:bold;">
                                {{ number_format($this->totalRequestedQty, 2) }}
                            </span>

                        </div>

                        <div>

                            <span class="text-gray-500">
                                Assigned Qty :
                            </span>

                            <span style="color:#1d4ed8;font-weight:bold;">
                                {{ number_format($this->totalAssignedQty, 2) }}
                            </span>

                        </div>

                        <div>

                            <span class="text-gray-500">
                                Total Amount :
                            </span>

                            <span style="color:#1d4ed8;font-weight:bold;">
                                Rp {{ number_format($this->totalAmount, 2) }}
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        @if ($showSplitQtyModal)
            @php
                $selectedSplitItem = $items->firstWhere(
                    'id',
                    (int) ($splitSelectedItems[0] ?? 0)
                );

                $preview = $this->splitQtyPreview;
                $uom = $selectedSplitItem?->uom_code ?? '';
            @endphp

            {{-- MODAL OVERLAY --}}
            <div
                class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-gray-950/60 px-4 py-6 backdrop-blur-sm"
                wire:keydown.escape="closeSplitQtyModal"
            >

                {{-- MODAL CONTAINER --}}
                <div
                    class="my-auto flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
                    style="width: min(780px, calc(100vw - 32px)); max-height: calc(100vh - 48px);"
                    wire:click.stop
                >

                    {{-- HEADER / MODAL KOP --}}
                    <div
                        class="flex w-full shrink-0 items-center justify-between px-5 py-4 text-white"
                        style="background: linear-gradient(90deg, #14532d 0%, #166534 100%);"
                    >
                        <div class="flex items-center gap-3">
                            <x-heroicon-o-scissors class="h-5 w-5 shrink-0 text-white" />

                            <div>
                                <h2 class="text-base font-bold uppercase tracking-wide text-white">
                                    SPLIT QUANTITY
                                </h2>

                                <p class="mt-1 text-xs text-green-100">
                                    Divide requested quantity into separate supplier assignment rows.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="closeSplitQtyModal"
                            class="rounded-lg p-1.5 text-white transition hover:bg-white/15"
                            title="Close"
                        >
                            <x-heroicon-o-x-mark class="h-5 w-5" />
                        </button>
                    </div>

                    {{-- BODY --}}
                    <div class="min-h-0 space-y-5 overflow-y-auto p-5 sm:p-6">

                        {{-- ITEM INFORMATION --}}
                        <section>
                            <div class="mb-4 flex items-center gap-2">
                                <div class="h-5 w-1 rounded-full bg-green-600"></div>

                                <h3 class="text-sm font-bold uppercase tracking-wide text-gray-800">
                                    Item Information
                                </h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-3">

                                <div>
                                    <label class="text-xs font-medium text-gray-500">
                                        Item Code
                                    </label>

                                    <div class="mt-1 text-sm font-bold text-gray-900">
                                        {{ $selectedSplitItem?->item_code ?? '-' }}
                                    </div>
                                </div>

                                <div>
                                    <label class="text-xs font-medium text-gray-500">
                                        Item Name
                                    </label>

                                    <div class="mt-1 text-sm font-bold text-gray-900">
                                        {{ $selectedSplitItem?->item_name ?? '-' }}
                                    </div>
                                </div>

                                <div>
                                    <label class="text-xs font-medium text-gray-500">
                                        Unit of Measurement
                                    </label>

                                    <div class="mt-1 text-sm font-bold text-gray-900">
                                        {{ $uom ?: '-' }}
                                    </div>
                                </div>

                            </div>
                        </section>

                        {{-- QUANTITY DISTRIBUTION --}}
                        <section>
                            <div class="mb-4 flex items-center gap-2">
                                <div class="h-5 w-1 rounded-full bg-green-600"></div>

                                <h3 class="text-sm font-bold uppercase tracking-wide text-gray-800">
                                    Quantity Distribution
                                </h3>
                            </div>

                            {{-- ORIGINAL QUANTITY --}}
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <label class="text-xs font-medium text-gray-500">
                                    Original Requested Quantity
                                </label>

                                <div class="mt-2 flex items-baseline gap-2">
                                    <span class="text-3xl font-extrabold tracking-tight text-gray-900">
                                        {{ number_format($preview['requested'], 2, '.', ',') }}
                                    </span>

                                    <span class="text-sm font-semibold text-gray-500">
                                        {{ $uom }}
                                    </span>
                                </div>
                            </div>

                            {{-- QUANTITY INPUT --}}
                            <div class="mt-5">
                                <label class="mb-2 block text-sm font-semibold text-gray-700">
                                    Quantity to Split
                                </label>

                                <div class="flex items-center overflow-hidden rounded-xl border border-gray-300 bg-white shadow-sm transition focus-within:border-green-600 focus-within:ring-1 focus-within:ring-green-600">

                                    <input
                                        type="number"
                                        min="0.01"
                                        max="{{ max(0, $preview['requested'] - 0.01) }}"
                                        step="0.01"
                                        wire:model.live="splitQtyInput"
                                        placeholder="0.00"
                                        class="min-w-0 flex-1 border-0 bg-transparent px-4 py-3 text-lg font-bold text-green-800 shadow-none focus:border-0 focus:ring-0"
                                    >

                                    @if ($uom)
                                        <span class="shrink-0 px-4 text-sm font-semibold text-gray-500">
                                            {{ $uom }}
                                        </span>
                                    @endif

                                </div>

                                <p class="mt-2 text-xs text-gray-500">
                                    Enter the quantity to move into the new assignment row.
                                    Quantity must be greater than zero and less than the original quantity.
                                </p>
                            </div>

                            {{-- SPLIT PREVIEW --}}
                            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">

                                {{-- ORIGINAL ROW --}}
                                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                                    <div class="flex items-center gap-2">
                                        <div class="rounded-lg bg-blue-100 p-1.5">
                                            <x-heroicon-o-document-text class="h-4 w-4 text-blue-700" />
                                        </div>

                                        <span class="text-xs font-bold uppercase tracking-wide text-blue-800">
                                            Original Row
                                        </span>
                                    </div>

                                    <div class="mt-4 text-3xl font-extrabold tabular-nums text-blue-900">
                                        {{ number_format($preview['valid'] ? $preview['remaining'] : $preview['requested'], 2, '.', ',') }}
                                    </div>

                                    <div class="mt-1 text-xs font-medium text-blue-700">
                                        Remaining Quantity
                                    </div>

                                    <div class="mt-4 border-t border-blue-200 pt-3 text-xs text-blue-800">
                                        Assigned Qty:

                                        <span class="font-bold tabular-nums">
                                            {{ number_format($preview['valid'] ? $preview['original_assigned'] : $preview['assigned'], 2, '.', ',') }}
                                        </span>
                                    </div>
                                </div>

                                {{-- NEW SPLIT ROW --}}
                                <div class="rounded-xl border border-green-200 bg-green-50 p-4">
                                    <div class="flex items-center gap-2">
                                        <div class="rounded-lg bg-green-100 p-1.5">
                                            <x-heroicon-o-plus-circle class="h-4 w-4 text-green-700" />
                                        </div>

                                        <span class="text-xs font-bold uppercase tracking-wide text-green-800">
                                            New Split Row
                                        </span>
                                    </div>

                                    <div class="mt-4 text-3xl font-extrabold tabular-nums text-green-900">
                                        {{ number_format($preview['valid'] ? $preview['split'] : 0, 2, '.', ',') }}
                                    </div>

                                    <div class="mt-1 text-xs font-medium text-green-700">
                                        New Requested Quantity
                                    </div>

                                    <div class="mt-4 border-t border-green-200 pt-3 text-xs text-green-800">
                                        Assigned Qty:

                                        <span class="font-bold tabular-nums">
                                            {{ number_format($preview['valid'] ? $preview['new_assigned'] : 0, 2, '.', ',') }}
                                        </span>
                                    </div>
                                </div>

                            </div>

                            {{-- INFORMATION --}}
                            <div class="mt-4 flex gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <x-heroicon-o-information-circle class="h-5 w-5 shrink-0 text-gray-500" />

                                <p class="text-xs leading-relaxed text-gray-600">
                                    Total Requested Qty and Assigned Qty will remain unchanged.
                                    Supplier and commercial information on the new row will be configured independently.
                                </p>
                            </div>

                        </section>

                    </div>

                    {{-- SPLIT QTY ACTION FOOTER --}}
                    <div class="flex shrink-0 items-center justify-between gap-3 border-t border-gray-200 bg-white px-5 py-4">

                        <button
                            type="button"
                            wire:click="closeSplitQtyModal"
                            class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            wire:click="confirmSplitQty"
                            wire:loading.attr="disabled"
                            wire:target="confirmSplitQty"
                            @disabled(! $preview['valid'] || ! $this->canEdit || $editingRow !== null)
                            class="inline-flex items-center gap-2 rounded-lg border border-green-700 bg-green-100 px-6 py-2.5 text-sm font-bold text-gray-900 shadow-sm transition hover:bg-green-200 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-heroicon-o-check-circle class="h-4 w-4" />

                            <span wire:loading.remove wire:target="confirmSplitQty">
                                Continue
                            </span>

                            <span wire:loading wire:target="confirmSplitQty">
                                Processing...
                            </span>
                        </button>

                    </div>

                    {{-- ERP SUMMARY FOOTER --}}
                    <div class="adm-items-summary">

                        <div>
                            <strong>Total Lines:</strong>
                            {{ $this->totalItems }}
                        </div>

                        <div class="adm-items-summary-values">

                            <div>
                                <strong>Requested Qty:</strong>
                                {{ number_format($this->totalRequestedQty, 2) }}
                            </div>

                            <div>
                                <strong>Assigned Qty:</strong>
                                {{ number_format($this->totalAssignedQty, 2) }}
                            </div>

                            <div>
                                <strong>Total Amount:</strong>
                                Rp {{ number_format($this->totalAmount, 2) }}
                            </div>

                        </div>

                    </div>

                </div>
            </div>
        @endif

    </div>
</div>