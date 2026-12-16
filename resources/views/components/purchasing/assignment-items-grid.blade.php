<div class="amr-assignment-grid">
<style>
    .amr-assignment-grid .amr-table-scroll {
        scrollbar-width: auto;
        scrollbar-color: #94A3B8 #E5E7EB;
    }

    .amr-assignment-grid .amr-table-scroll::-webkit-scrollbar {
        height: 13px;
        width: 8px;
    }

    .amr-assignment-grid .amr-table-scroll::-webkit-scrollbar-track {
        background: #E5E7EB;
        border-radius: 8px;
    }

    .amr-assignment-grid .amr-table-scroll::-webkit-scrollbar-thumb {
        background: #94A3B8;
        border-radius: 8px;
        border: 2px solid #E5E7EB;
    }

    .amr-assignment-grid .amr-table-scroll::-webkit-scrollbar-thumb:hover {
        background: #64748B;
    }
</style>

    <div class="overflow-hidden rounded-xl border border-[#DCE3ED] bg-white shadow-sm">

        {{-- ASSIGNMENT ITEMS HEADER --}}
        <div style="
            display:flex;
            align-items:center;
            gap:12px;
            padding:10px 18px;
            min-height:58px;
            background:linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
        ">
            <div style="
                display:flex;
                align-items:center;
                justify-content:center;
                width:38px;
                height:38px;
                flex-shrink:0;
                border:1px solid rgba(255,255,255,.25);
                border-radius:9px;
                background:rgba(255,255,255,.10);
            ">
                <x-heroicon-o-clipboard-document-list
                    style="width:25px;height:25px;color:#FFFFFF;"
                />
            </div>

            <div>
                <div style="font-size:15px;font-weight:800;color:#FFFFFF;line-height:1.4;">
                    Assignment Items
                </div>

                <div style="font-size:11px;color:#DBEAFE;line-height:1.4;">
                    @if ($this->canEdit)
                        Assign supplier, quantity and pricing for each material.
                    @else
                        Material items and their assigned quantities, suppliers and pricing.
                    @endif
                </div>
            </div>
        </div>

        <div class="p-4">

        @if ($this->canEdit)
            @php
                $selectedCount = collect($selectedSplitItems)
                    ->filter(fn ($selected) => (bool) $selected)
                    ->count();
            @endphp

        @endif

        {{-- ========================================================= --}}
        {{-- ERP Grid --}}
        {{-- ========================================================= --}}

        <div
            class="
                mt-3
                rounded-xl
                border
                border-gray-200
                bg-white
                shadow-sm
                overflow-hidden
            "
            wire:loading.class="opacity-60"
        >

        {{-- ===================================================== --}}
        {{-- Scroll Area --}}
        {{-- ===================================================== --}}

        <div
            class="amr-table-scroll"
            style="
                display:block;
                width:100%;
                max-width:100%;
                overflow-x:auto;
                overflow-y:auto;
                max-height:500px;
                -webkit-overflow-scrolling:touch;
            "
        >

            <table
                class="min-w-full"
                style="
                    width:max-content;
                    min-width:100%;
                    table-layout:auto;
                    border-collapse:collapse;
                "
            >
                <thead
                    class="
                        sticky
                        top-0
                        z-30
                        bg-[#17366B]
                        shadow-sm
                    "
                >

                    <tr class="border-b text-[11px] font-semibold uppercase tracking-wide text-white">

                        @if ($this->canEdit)
                            <th class="border-b bg-gray-100 px-2 py-2 text-center font-semibold uppercase tracking-wide text-gray-700">
                                Split
                            </th>
                        @endif

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            #
                        </th>

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            Item Code
                        </th>

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            Item Name
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Description
                        </th>                    

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            UOM
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Journal (COA)
                        </th>                        

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            Requested
                        </th>

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            Assigned
                        </th>

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            Supplier
                        </th>

                        <th class="
                                    border-b
                                    bg-gray-100
                                    px-2
                                    py-2
                                    font-semibold
                                    uppercase
                                    tracking-wide
                                    text-gray-700
                                    ">
                            Unit Price
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Disc %
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Disc Amt
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Tax
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Tax %
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Tax Amt
                        </th>

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                text-center
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                            "
                        >
                            Grand Total
                        </th>


                        @if ($this->canEdit)

                        <th
                            class="
                                border-b
                                bg-gray-100
                                px-2
                                py-2
                                font-semibold
                                uppercase
                                tracking-wide
                                text-gray-700
                                text-center
                            "
                        >
                            Action
                        </th>

                        @endif

                    </tr>

                    </thead>

                    <tbody>

                        @forelse ($items as $item)

                            @php
                                $statusColor = match ($item->status) {
                                    'draft' => 'gray',
                                    'assigned' => 'warning',
                                    'approved' => 'success',
                                    'completed' => 'success',
                                    'cancelled' => 'danger',
                                    default => 'gray',
                                };
                            @endphp

                            <tr
                                wire:key="assignment-item-{{ $item->id }}"
                                class="transition-colors hover:bg-gray-50"
                            >

                                @if ($this->canEdit)
                                    <td class="border px-2 py-1 text-center">
                                        @if (isset($splitBlockedItems[$item->id]))
                                            <input
                                                type="checkbox"
                                                disabled
                                                title="{{ $splitBlockedItems[$item->id] }}"
                                                class="rounded border-gray-300 text-gray-400"
                                            >

                                            <div class="mt-1 text-[9px] leading-tight text-red-600">
                                                Referenced by PO
                                            </div>
                                        @else
                                            <input
                                                type="checkbox"
                                                wire:model.live="selectedSplitItems.{{ $item->id }}"
                                                value="1"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                                title="Select item for Split MR"
                                            >
                                        @endif
                                    </td>
                                @endif

                                <td class="border px-2 py-1 text-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="border px-2 py-1 text-center">
                                    {{ $item->purchaseRequisitionItem?->item?->item_code ?? '-' }}
                                </td>

                                <td class="border px-2 py-1.5">
                                    {{ $item->purchaseRequisitionItem?->item?->item_name ?? '-' }}
                                </td>

                                <td class="border px-2 py-1.5">
                                    {{ $item->purchaseRequisitionItem?->remarks ?? '-' }}
                                </td>                          

                                <td class="border px-2 py-1.5 text-center">
                                    {{ $item->purchaseRequisitionItem?->uom?->uom_name ?? '-' }}
                                </td>

                                <td class="border px-2 py-1.5 text-center">
                                    {{ $item->purchaseRequisitionItem?->allocationJournal?->display_name ?? '-' }}
                                </td>                                

                                <td class="border px-2 py-1.5 text-center">
                                    {{ number_format((float) $item->requested_qty, 2) }}
                                </td>

                                <td class="border px-2 py-1.5 text-center">

                                    @if ($this->canEdit && $editingRow === $item->id)

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            inputmode="decimal"
                                            onkeydown="return !['e', 'E', '+', '-'].includes(event.key)"
                                            wire:model.live="assignedQty.{{ $item->id }}"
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

                                        {{ number_format($item->assigned_qty, 2) }}

                                    @endif

                                </td>

                                <td class="border px-2 py-1.5">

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
                                                    supplier.name.toLowerCase().includes(term)
                                                );
                                            },

                                            get selectedName() {
                                                return this.suppliers.find(
                                                    supplier => supplier.id === this.selectedId
                                                )?.name ?? '';
                                            },

                                            openDropdown() {
                                                this.open = true;
                                                this.search = '';

                                                this.$nextTick(() => {
                                                    const trigger = this.$refs.trigger;
                                                    const panel = this.$refs.panel;

                                                    if (!trigger || !panel) return;

                                                    const rect = trigger.getBoundingClientRect();
                                                    const width = Math.min(320, window.innerWidth - 24);

                                                    panel.style.width = `${width}px`;
                                                    panel.style.left = `${Math.max(
                                                        12,
                                                        Math.min(rect.left, window.innerWidth - width - 12)
                                                    )}px`;

                                                    const panelHeight = panel.offsetHeight;
                                                    let top = rect.bottom + 6;

                                                    if (top + panelHeight > window.innerHeight - 12) {
                                                        top = rect.top - panelHeight - 6;
                                                    }

                                                    panel.style.top = `${Math.max(
                                                        12,
                                                        Math.min(top, window.innerHeight - panelHeight - 12)
                                                    )}px`;

                                                    this.$nextTick(() => {
                                                        this.$refs.supplierSearch?.focus();
                                                    });
                                                });
                                            },

                                            closeDropdown() {
                                                this.open = false;
                                                this.search = '';
                                            },

                                            selectSupplier(supplier) {
                                                this.selectedId = supplier.id;

                                                $wire.set(
                                                    'selectedSupplier.{{ $item->id }}',
                                                    supplier.id
                                                );

                                                this.closeDropdown();
                                            }
                                        }"
                                        @click.window="
                                            if (
                                                open
                                                && !$refs.trigger?.contains($event.target)
                                                && !$refs.panel?.contains($event.target)
                                            ) closeDropdown()
                                        "
                                        @scroll.window="if (open) closeDropdown()"
                                        @resize.window="if (open) closeDropdown()"
                                    >
                                        {{-- Supplier Trigger --}}
                                        <button
                                            x-ref="trigger"
                                            type="button"
                                            @click="open ? closeDropdown() : openDropdown()"
                                            class="flex w-full min-w-0 items-center justify-between gap-2 rounded-md border border-gray-300 bg-white px-2 py-2 text-xs shadow-sm transition hover:border-green-500 focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-500/20"
                                        >
                                            <span
                                                class="min-w-0 truncate text-left"
                                                :class="selectedName ? 'text-gray-800' : 'text-gray-400'"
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

                                        {{-- Search Panel: rendered outside the table --}}
                                        <template x-teleport="body">
                                            <div
                                                x-ref="panel"
                                                x-cloak
                                                x-show="open"
                                                x-transition
                                                style="display: none;"
                                                class="fixed z-[10000] flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl"
                                                style="max-height: calc(100vh - 24px);"
                                            >
                                                <div class="border-b border-gray-100 bg-gray-50 p-3">
                                                    <div class="relative">
                                                        <svg
                                                            class="absolute left-3 top-2.5 h-4 w-4 text-gray-400"
                                                            xmlns="http://www.w3.org/2000/svg"
                                                            fill="none"
                                                            viewBox="0 0 24 24"
                                                            stroke="currentColor"
                                                        >
                                                            <circle cx="11" cy="11" r="7" stroke-width="2"/>
                                                            <path d="m20 20-4-4" stroke-width="2"/>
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

                                                <div
                                                    class="min-h-0 overflow-y-auto overscroll-contain p-2"
                                                    style="max-height: 396px; overflow-y: auto; scrollbar-gutter: stable;"
                                                >
                                                    <button
                                                        type="button"
                                                        @click="
                                                            selectedId = '';
                                                            $wire.set('selectedSupplier.{{ $item->id }}', '');
                                                            closeDropdown();
                                                        "
                                                        class="flex h-9 min-h-[36px] w-full shrink-0 items-center justify-between gap-3 rounded-lg px-3 text-left text-xs transition hover:bg-green-50"
                                                    >
                                                        -- Select Supplier --
                                                    </button>

                                                    <template
                                                        x-for="supplier in filteredSuppliers"
                                                        :key="supplier.id"
                                                    >
                                                        <button
                                                            type="button"
                                                            @click="selectSupplier(supplier)"
                                                            class="flex h-9 min-h-[36px] w-full shrink-0 items-center justify-between gap-3 rounded-lg px-3 text-left text-xs transition hover:bg-green-50"
                                                            :class="selectedId === supplier.id
                                                                ? 'bg-green-50 font-semibold text-green-700'
                                                                : 'text-gray-700'"
                                                        >
                                                            <span class="min-w-0 truncate" x-text="supplier.name"></span>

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

                                                    <div
                                                        x-show="filteredSuppliers.length === 0"
                                                        class="px-3 py-6 text-center text-xs text-gray-400"
                                                    >
                                                        No supplier found.
                                                    </div>
                                                </div>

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

                                    @if ($this->canEdit && $editingRow === $item->id)

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model.live="unitPrices.{{ $item->id }}"
                                            class="
                                                w-28
                                                rounded-md
                                                border-gray-300
                                                text-right
                                                text-xs
                                            "
                                        >

                                    @else

                                        Rp. {{ number_format($item->unit_price, 2) }}

                                    @endif

                                </td>

                                <td class="border px-2 py-1.5 text-right">

                                    @if ($this->canEdit && $editingRow === $item->id)

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model.live="discountPercents.{{ $item->id }}"
                                            class="
                                                w-20
                                                rounded-md
                                                border-gray-300
                                                text-right
                                                text-xs
                                            "
                                        >

                                    @else

                                        {{ number_format((float) $item->discount_percent, 2) }} %

                                    @endif

                                </td>

                                <td class="border px-2 py-1.5 text-right">

                                    @if ($this->canEdit && $editingRow === $item->id)

                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            wire:model.live="discountAmounts.{{ $item->id }}"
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

                                <td class="border px-2 py-1.5">

                                    @if ($this->canEdit && $editingRow === $item->id)

                                        <select
                                            wire:model.live="selectedTax.{{ $item->id }}"
                                            class="w-full rounded-md border-gray-300 text-xs"
                                        >
                                            <option value="">-- Select Tax --</option>

                                            @foreach ($taxes as $tax)

                                                <option value="{{ $tax->id }}">
                                                    {{ $tax->tax_name }}
                                                </option>

                                            @endforeach

                                        </select>

                                    @else

                                        {{ $item->tax_name ?? '-' }}

                                    @endif

                                </td>

                                <td class="border px-2 py-1.5 text-right">

                                    {{ number_format((float) $item->tax_percent, 2) }} %

                                </td>

                                <td class="border px-2 py-1.5 text-right">

                                    Rp {{ number_format((float) $item->tax_amount, 2) }}

                                </td>

                                <td class="border px-2 py-1.5 text-right font-semibold text-blue-700">

                                    Rp {{ number_format((float) $item->grand_total, 2) }}

                                </td>


                                @if ($this->canEdit)

                                <td class="border px-2 py-1.5 text-center">

                                    @if ($this->canEdit && $editingRow === $item->id)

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
                                                color="gray"
                                                size="xs"
                                                icon="heroicon-o-x-mark"
                                                wire:click="cancelEdit"
                                                class="min-w-[92px] justify-center rounded-lg"
                                            >
                                                Cancel
                                            </x-filament::button>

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

                                        <span>Edit</span>
                                    </button>

                                    @endif

                                </td>

                                @endif


                            </tr>

                            @empty

                            <tr>

                                <td
                                    colspan="{{ $this->canEdit ? 18 : 16 }}"
                                    class="
                                        border
                                        py-20
                                        align-middle
                                    "
                                >

                                    <div class="text-center">

                                        {{-- Icon --}}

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

                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke-width="1.5"
                                                stroke="currentColor"
                                                class="h-10 w-10 text-gray-400"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M20.25 7.5v10.125A2.625 2.625 0 0117.625 20.25H6.375A2.625 2.625 0 013.75 17.625V7.5m16.5 0L18.75 4.875A2.625 2.625 0 0016.125 3H7.875A2.625 2.625 0 005.25 4.875L3.75 7.5m16.5 0H3.75"
                                                />
                                            </svg>

                                        </div>

                                        {{-- Title --}}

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

                                        {{-- Description --}}

                                        <div
                                            class="
                                                mt-2
                                                text-xs
                                                text-gray-500
                                            "
                                        >
                                            No material has been assigned to this document yet.
                                        </div>

                                    </div>

                                </td>

                            </tr>

                            @endempty

                 </tbody>

                </table>

                </div>
                {{-- End Scroll Area --}}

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
                    <div class="amr-items-summary">

                        {{-- Left Summary --}}

                        <div class="flex items-center gap-6">

                            <div>
                                <span class="text-gray-500">
                                    Total Lines :
                                </span>

                                <span style="color:#1d4ed8;font-weight:bold;">
                                    {{ $this->totalItems }}
                                </span>
                            </div>

                        </div>

                        {{-- Right Summary --}}

                        <div class="amr-items-summary-values">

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

                {{-- Close ERP Grid Container --}}
                </div>

                @if ($showSplitQtyModal && $splitQtyItemId)
                    @php
                        $splitItem = $items->firstWhere('id', $splitQtyItemId);
                        $preview = $this->splitQtyPreview;
                        $splitUom = $splitItem?->uom_name
                            ?? $splitItem?->purchaseRequisitionItem?->uom?->uom_name
                            ?? 'PCS';
                    @endphp

                    @if ($splitItem)
                        {{-- MODAL OVERLAY --}}
                        <div
                            class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto bg-gray-950/60 px-4 py-6 backdrop-blur-sm"
                            wire:keydown.escape="closeSplitQtyModal"
                            wire:click.self="closeSplitQtyModal"
                        >
                            {{-- MODAL CONTAINER --}}
                            <div
                                class="my-auto flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
                                style="width:min(780px,calc(100vw - 32px));max-height:calc(100vh - 48px);"
                                wire:key="amr-split-qty-modal"
                                wire:click.stop
                            >

                                {{-- HEADER --}}
                                <div
                                    class="flex w-full shrink-0 items-center justify-between px-5 py-4 text-white"
                                    style="background:linear-gradient(105deg,#14532d 0%,#166534 55%,#15803d 100%);"
                                >
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-lg border border-white/20 bg-white/10">
                                            <x-heroicon-o-scissors class="h-5 w-5 text-white" />
                                        </div>

                                        <div>
                                            <h3 class="text-sm font-extrabold uppercase tracking-wide">
                                                Split Quantity
                                            </h3>

                                            <p class="mt-0.5 text-xs text-green-100">
                                                Divide the requested quantity into two AMR item rows.
                                            </p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="closeSplitQtyModal"
                                        class="rounded-lg p-1.5 text-white transition hover:bg-white/15"
                                        aria-label="Close modal"
                                    >
                                        <x-heroicon-o-x-mark class="h-5 w-5" />
                                    </button>
                                </div>

                                {{-- BODY --}}
                                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">

                                    {{-- ITEM INFORMATION --}}
                                    <section>
                                        <h4 class="mb-3 text-xs font-extrabold uppercase tracking-wide text-gray-800">
                                            Item Information
                                        </h4>

                                        <div class="grid grid-cols-1 gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-3">

                                            <div>
                                                <p class="text-[10px] text-gray-500">Item Code</p>
                                                <p class="mt-1 text-xs font-extrabold text-gray-900">
                                                    {{ $splitItem->item_code ?? $splitItem->purchaseRequisitionItem?->item?->item_code ?? '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-[10px] text-gray-500">Item Name</p>
                                                <p class="mt-1 text-xs font-extrabold text-gray-900">
                                                    {{ $splitItem->item_name ?? $splitItem->purchaseRequisitionItem?->item?->item_name ?? '-' }}
                                                </p>
                                            </div>

                                            <div>
                                                <p class="text-[10px] text-gray-500">Unit of Measurement</p>
                                                <p class="mt-1 text-xs font-extrabold text-gray-900">
                                                    {{ $splitUom }}
                                                </p>
                                            </div>

                                        </div>
                                    </section>

                                    {{-- QUANTITY DISTRIBUTION --}}
                                    <section>
                                        <h4 class="mb-3 text-xs font-extrabold uppercase tracking-wide text-gray-800">
                                            Quantity Distribution
                                        </h4>

                                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                            <p class="text-xs text-gray-500">
                                                Original Requested Quantity
                                            </p>

                                            <div class="mt-1 flex items-baseline gap-2">
                                                <span class="text-3xl font-extrabold tabular-nums text-gray-950">
                                                    {{ number_format((float) $splitItem->requested_qty, 2) }}
                                                </span>

                                                <span class="text-xs font-semibold text-gray-500">
                                                    {{ $splitUom }}
                                                </span>
                                            </div>

                                            <div class="mt-2 text-xs text-gray-500">
                                                Current Assigned Qty:
                                                <strong class="text-gray-800">
                                                    {{ number_format((float) $splitItem->assigned_qty, 2) }}
                                                </strong>
                                            </div>
                                        </div>
                                    </section>

                                    {{-- QUANTITY INPUT --}}
                                    <section>
                                        <label class="mb-2 block text-xs font-bold text-gray-700">
                                            Quantity to Split
                                        </label>

                                        <div class="flex w-full items-center overflow-hidden rounded-xl border border-gray-300 bg-white focus-within:border-green-600 focus-within:ring-1 focus-within:ring-green-600">

                                            <input
                                                type="number"
                                                min="0.0001"
                                                max="{{ $splitItem->requested_qty }}"
                                                step="0.0001"
                                                inputmode="decimal"
                                                wire:model.live.debounce.300ms="splitQtyInput"
                                                onkeydown="return !['e','E','+','-'].includes(event.key)"
                                                class="min-w-0 flex-1 border-0 bg-transparent py-3 pl-4 pr-2 text-sm font-semibold text-gray-900 shadow-none outline-none ring-0 focus:border-0 focus:outline-none focus:ring-0"
                                                placeholder="0.00"
                                            />

                                            <span class="flex shrink-0 items-center px-4 text-xs font-semibold text-gray-500">
                                                {{ $splitUom }}
                                            </span>

                                        </div>

                                        <p class="mt-1 text-[11px] leading-relaxed text-gray-500">
                                            Enter a quantity greater than zero and less than the original quantity. Maximum 4 decimal places.
                                        </p>

                                        @if ($splitQtyInput !== '' && !($preview['valid'] ?? false))
                                            <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                                Invalid quantity. Split quantity must be greater than zero and less than the original requested quantity.
                                            </p>
                                        @endif
                                    </section>

                                    {{-- SPLIT PREVIEW --}}
                                    <section>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                                            {{-- ORIGINAL ROW --}}
                                            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                                                <div class="flex items-center gap-2">
                                                    <div class="rounded-lg bg-blue-100 p-1.5">
                                                        <x-heroicon-o-document-text class="h-4 w-4 text-blue-700" />
                                                    </div>

                                                    <span class="text-xs font-extrabold uppercase tracking-wide text-blue-800">
                                                        Original Row
                                                    </span>
                                                </div>

                                                <div class="mt-4 text-3xl font-extrabold tabular-nums text-blue-900">
                                                    {{ number_format($preview['valid'] ? $preview['original_requested'] : (float) $splitItem->requested_qty, 2) }}
                                                </div>

                                                <div class="mt-1 text-xs font-medium text-blue-700">
                                                    Remaining Quantity
                                                </div>

                                                <div class="mt-4 border-t border-blue-200 pt-3 text-xs text-blue-800">
                                                    Assigned Qty:
                                                    <strong class="font-extrabold tabular-nums">
                                                        {{ number_format($preview['valid'] ? $preview['original_assigned'] : (float) $splitItem->assigned_qty, 2) }}
                                                    </strong>
                                                </div>
                                            </div>

                                            {{-- NEW SPLIT ROW --}}
                                            <div class="rounded-xl border border-green-200 bg-green-50 p-4">
                                                <div class="flex items-center gap-2">
                                                    <div class="rounded-lg bg-green-100 p-1.5">
                                                        <x-heroicon-o-plus-circle class="h-4 w-4 text-green-700" />
                                                    </div>

                                                    <span class="text-xs font-extrabold uppercase tracking-wide text-green-800">
                                                        New Split Row
                                                    </span>
                                                </div>

                                                <div class="mt-4 text-3xl font-extrabold tabular-nums text-green-900">
                                                    {{ number_format($preview['valid'] ? $preview['new_requested'] : 0, 2) }}
                                                </div>

                                                <div class="mt-1 text-xs font-medium text-green-700">
                                                    New Requested Quantity
                                                </div>

                                                <div class="mt-4 border-t border-green-200 pt-3 text-xs text-green-800">
                                                    Assigned Qty:
                                                    <strong class="font-extrabold tabular-nums">
                                                        {{ number_format($preview['valid'] ? $preview['new_assigned'] : 0, 2) }}
                                                    </strong>
                                                </div>
                                            </div>

                                        </div>
                                    </section>

                                    {{-- INFORMATION --}}
                                    <div class="flex gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                                        <x-heroicon-o-information-circle class="h-5 w-5 shrink-0 text-gray-500" />

                                        <p class="text-xs leading-relaxed text-gray-600">
                                            Total Requested Qty and Assigned Qty will remain unchanged.
                                            Supplier and commercial information on the new row will be configured independently.
                                        </p>
                                    </div>

                                    {{-- SPLIT TOTAL PREVIEW --}}
                                    @if ($preview['valid'] ?? false)
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                                            <div class="rounded-lg border border-gray-200 bg-white px-4 py-3">
                                                <p class="text-[10px] font-bold uppercase text-gray-500">
                                                    Total Requested After Split
                                                </p>
                                                <p class="mt-1 text-sm font-extrabold text-gray-900">
                                                    {{ number_format($preview['original_requested'] + $preview['new_requested'], 2) }}
                                                    {{ $splitUom }}
                                                </p>
                                            </div>

                                            <div class="rounded-lg border border-gray-200 bg-white px-4 py-3">
                                                <p class="text-[10px] font-bold uppercase text-gray-500">
                                                    Total Assigned After Split
                                                </p>
                                                <p class="mt-1 text-sm font-extrabold text-gray-900">
                                                    {{ number_format($preview['original_assigned'] + $preview['new_assigned'], 2) }}
                                                    {{ $splitUom }}
                                                </p>
                                            </div>

                                        </div>
                                    @endif

                                </div>

                                {{-- ACTION FOOTER --}}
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
                                        @disabled(!($preview['valid'] ?? false) || !$this->canEdit || $editingRow !== null)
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

                            </div>
                        </div>
                    @endif
                @endif

        </div>
    </div>
</div>