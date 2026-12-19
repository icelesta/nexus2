<x-filament-panels::page>
    <div
        wire:poll.30s="refreshTrackingData"
        x-data="{
            slideTimer: null,
            clockTimer: null,

            startRotation() {
                this.updateClock();

                this.clockTimer = setInterval(() => {
                    this.updateClock();
                }, 1000);
            },

            updateClock() {
                const now = new Date();

                const dateElement = document.getElementById('purchaseTrackingDate');
                const timeElement = document.getElementById('purchaseTrackingTime');

                if (dateElement) {
                    dateElement.textContent = now.toLocaleDateString('en-GB', {
                        weekday: 'short',
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });
                }

                if (timeElement) {
                    timeElement.textContent = now.toLocaleTimeString('en-GB', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    });
                }
            },

            stopRotation() {
                if (this.slideTimer) {
                    clearInterval(this.slideTimer);
                }

                if (this.clockTimer) {
                    clearInterval(this.clockTimer);
                }
            }
        }"
        x-init="startRotation()"
        x-on:livewire:navigating.window="stopRotation()"
        class="purchase-tracking-monitor space-y-5"
    >

        @php
            $totalItems = count($trackingItems);

            $startItem = $totalItems > 0
                ? (($currentPage - 1) * $perPage) + 1
                : 0;

            $endItem = min(
                $currentPage * $perPage,
                $totalItems
            );

            $paginatedItems = array_slice(
                $trackingItems,
                ($currentPage - 1) * $perPage,
                $perPage
            );
        @endphp

        {{-- ========================================================= --}}
        {{-- INDUSTRIAL OIL & GAS HEADER --}}
        {{-- ========================================================= --}}

        <div
            class="relative isolate overflow-hidden rounded-2xl bg-slate-950 text-white shadow-xl"
            style="
                background-image:
                    linear-gradient(
                        100deg,
                        rgba(4, 13, 34, 0.97) 0%,
                        rgba(12, 34, 72, 0.91) 52%,
                        rgba(12, 29, 57, 0.84) 100%
                    ),
                    repeating-linear-gradient(
                        0deg,
                        transparent 0px,
                        transparent 38px,
                        rgba(103, 232, 249, 0.055) 39px,
                        transparent 40px
                    ),
                    repeating-linear-gradient(
                        90deg,
                        transparent 0px,
                        transparent 58px,
                        rgba(103, 232, 249, 0.045) 59px,
                        transparent 60px
                    ),
                    url('/images/nexus/purchase-order-oilgas-banner.png');

                background-position: center;
                background-size: cover;
            "
        >
            {{-- Industrial decorative lines --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div
                    class="absolute -right-20 -top-36 h-96 w-96 rounded-full border border-cyan-300/10"
                ></div>

                <div
                    class="absolute -right-10 -top-24 h-80 w-80 rounded-full border border-cyan-300/10"
                ></div>

                <div
                    class="absolute right-40 top-0 h-full w-px bg-cyan-300/10"
                ></div>

                <div
                    class="absolute right-72 top-0 h-full w-px bg-white/5"
                ></div>
            </div>

            <div
                class="relative z-10 flex flex-col justify-between gap-6 px-6 py-7 md:flex-row md:items-center md:px-8 md:py-8"
            >

                {{-- LEFT: ICON + TITLE --}}
                <div class="flex items-center gap-5">

                    {{-- CUBE ICON --}}
                    <div class="flex shrink-0 items-center justify-center">
                        <svg
                            width="64"
                            height="64"
                            viewBox="0 0 64 64"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M32 4L56 17V46L32 60L8 46V17L32 4Z"
                                stroke="white"
                                stroke-width="2.5"
                                stroke-linejoin="round"
                            />

                            <path
                                d="M8 17L32 31L56 17"
                                stroke="white"
                                stroke-width="2.5"
                                stroke-linejoin="round"
                            />

                            <path
                                d="M32 31V60"
                                stroke="white"
                                stroke-width="2.5"
                                stroke-linejoin="round"
                            />

                            <path
                                d="M32 4V31"
                                stroke="white"
                                stroke-width="1.5"
                                opacity=".45"
                            />
                        </svg>
                    </div>

                    {{-- VERTICAL DIVIDER --}}
                    <div class="h-16 w-1 shrink-0 rounded-full bg-white/90"></div>

                    {{-- TITLE --}}
                    <div>
                        <div class="mb-2 text-xs font-black uppercase tracking-[0.35em] text-cyan-300">
                            NEXUS 2.0 | PURCHASING CONTROL
                        </div>

                        <h1 class="text-3xl font-black tracking-wide text-white md:text-4xl">
                            PURCHASE TRACKING
                        </h1>

                        <p class="mt-2 text-sm text-slate-200">
                            Outstanding Order
                            <span class="font-bold text-amber-300">(PO & DM)</span>
                        </p>
                    </div>
                </div>

                {{-- RIGHT: DATE + CLOCK --}}
                <div class="min-w-56 text-left md:text-right">

                    <div
                        id="purchaseTrackingDate"
                        class="text-sm font-bold text-slate-200"
                    >
                        {{ now()->format('D, d M Y') }}
                    </div>

                    <div
                        id="purchaseTrackingTime"
                        class="mt-1 text-4xl font-black leading-none tracking-wide text-white md:text-5xl"
                        style="font-variant-numeric: tabular-nums;"
                    >
                        {{ now()->format('H:i:s') }}
                    </div>

                    <div class="mt-3 text-xs font-bold uppercase tracking-wider text-cyan-300">
                        <span class="mr-1 inline-block h-2 w-2 rounded-full bg-emerald-400"></span>
                        Live Monitoring
                    </div>

                </div>
            </div>
        </div>

        {{-- ========================================================= --}}
        {{-- PREMIUM INDUSTRIAL KPI SUMMARY --}}
        {{-- ========================================================= --}}

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">

            {{-- OUTSTANDING ITEMS --}}
            <div class="group relative isolate overflow-hidden rounded-2xl border border-blue-300/30 bg-gradient-to-br from-slate-800 via-blue-900 to-blue-950 p-5 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">

                <div class="pointer-events-none absolute -right-5 -top-5 opacity-[0.13] transition duration-300 group-hover:scale-110 group-hover:opacity-20">
                    <x-heroicon-o-clipboard-document-list class="h-36 w-36 text-blue-100" />
                </div>

                <div class="relative z-10">
                    <div class="text-xs font-black uppercase tracking-wider text-blue-200">
                        Outstanding Items
                    </div>

                    <div class="mt-3 text-4xl font-black tracking-tight tabular-nums">
                        {{ $summary['total'] ?? 0 }}
                    </div>

                    <div class="mt-3 flex items-center gap-2 text-xs font-semibold text-blue-200">
                        <span class="h-2 w-2 rounded-full bg-blue-300"></span>
                        Total open purchasing items
                    </div>
                </div>

                <div class="absolute bottom-0 left-0 h-1 w-full bg-blue-400/70"></div>
            </div>


            {{-- OVERDUE --}}
            <div class="group relative isolate overflow-hidden rounded-2xl border border-red-300/40 bg-gradient-to-br from-red-700 via-red-800 to-red-950 p-5 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">

                <div class="pointer-events-none absolute -right-5 -top-5 opacity-[0.14] transition duration-300 group-hover:scale-110 group-hover:opacity-25">
                    <x-heroicon-o-exclamation-triangle class="h-36 w-36 text-red-100" />
                </div>

                <div class="relative z-10">
                    <div class="text-xs font-black uppercase tracking-wider text-red-100">
                        Overdue
                    </div>

                    <div class="mt-3 text-4xl font-black tracking-tight tabular-nums">
                        {{ $summary['overdue'] ?? 0 }}
                    </div>

                    <div class="mt-3 flex items-center gap-2 text-xs font-semibold text-red-100">
                        <span class="h-2 w-2 rounded-full bg-red-300"></span>
                        Delivery past due date
                    </div>
                </div>

                <div class="absolute bottom-0 left-0 h-1 w-full bg-red-300/80"></div>
            </div>


            {{-- PARTIAL --}}
            <div class="group relative isolate overflow-hidden rounded-2xl border border-amber-300/40 bg-gradient-to-br from-amber-600 via-amber-700 to-amber-900 p-5 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">

                <div class="pointer-events-none absolute -right-5 -top-5 opacity-[0.15] transition duration-300 group-hover:scale-110 group-hover:opacity-25">
                    <x-heroicon-o-truck class="h-36 w-36 text-amber-100" />
                </div>

                <div class="relative z-10">
                    <div class="text-xs font-black uppercase tracking-wider text-amber-100">
                        Partial
                    </div>

                    <div class="mt-3 text-4xl font-black tracking-tight tabular-nums">
                        {{ $summary['partial'] ?? 0 }}
                    </div>

                    <div class="mt-3 flex items-center gap-2 text-xs font-semibold text-amber-100">
                        <span class="h-2 w-2 rounded-full bg-amber-200"></span>
                        Partially received items
                    </div>
                </div>

                <div class="absolute bottom-0 left-0 h-1 w-full bg-amber-300/80"></div>
            </div>


            {{-- ON TRACK --}}
            <div class="group relative isolate overflow-hidden rounded-2xl border border-emerald-300/40 bg-gradient-to-br from-emerald-600 via-emerald-700 to-emerald-950 p-5 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl">

                <div class="pointer-events-none absolute -right-5 -top-5 opacity-[0.15] transition duration-300 group-hover:scale-110 group-hover:opacity-25">
                    <x-heroicon-o-check-circle class="h-36 w-36 text-emerald-100" />
                </div>

                <div class="relative z-10">
                    <div class="text-xs font-black uppercase tracking-wider text-emerald-100">
                        On Track
                    </div>

                    <div class="mt-3 text-4xl font-black tracking-tight tabular-nums">
                        {{ $summary['on_track'] ?? 0 }}
                    </div>

                    <div class="mt-3 flex items-center gap-2 text-xs font-semibold text-emerald-100">
                        <span class="h-2 w-2 rounded-full bg-emerald-200"></span>
                        Within delivery schedule
                    </div>
                </div>

                <div class="absolute bottom-0 left-0 h-1 w-full bg-emerald-300/80"></div>
            </div>

        </div>

        {{-- ========================================================= --}}
        {{-- TRACKING TABLE --}}
        {{-- ========================================================= --}}

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">

            {{-- TABLE HEADER + MONITOR BUTTON --}}
            <div class="flex flex-col justify-between gap-3 border-b border-slate-200 bg-slate-900 px-5 py-4 text-white md:flex-row md:items-center">

                <div>
                    <h2 class="text-lg font-black tracking-wide">
                        PROCUREMENT DELIVERY STATUS
                    </h2>

                    <p class="mt-1 text-xs text-slate-300">
                        Outstanding item monitoring
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4">

                    <a
                        href="{{ route('purchase-tracking.monitor.index') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-lg border border-cyan-400/40 bg-blue-600 px-4 py-2.5 text-xs font-black text-white shadow-lg transition hover:bg-blue-500"
                    >
                        <x-heroicon-o-computer-desktop class="h-5 w-5" />

                        MONITOR DISPLAY

                        <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
                    </a>

                    <div class="whitespace-nowrap text-sm font-bold text-cyan-300">
                        Page {{ $currentPage }} / {{ $totalPages }}
                    </div>

                </div>
            </div>


        {{-- TABLE CONTENT --}}
        @if (count($trackingItems) > 0)

            <div class="overflow-x-auto">

                <table class="w-full min-w-[1100px] text-left text-sm">

                    <thead class="bg-slate-800 text-xs uppercase tracking-wider text-white">
                        <tr>
                            <th class="px-4 py-4">No.</th>
                            <th class="px-4 py-4">Source</th>
                            <th class="px-4 py-4">Document No.</th>
                            <th class="px-4 py-4">Supplier</th>
                            <th class="px-4 py-4">Item Description</th>
                            <th class="px-4 py-4 text-right">Ordered</th>
                            <th class="px-4 py-4 text-right">Received</th>
                            <th class="px-4 py-4 text-right">Outstanding</th>
                            <th class="px-4 py-4">Delivery Date</th>
                            <th class="px-4 py-4 text-center">Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200">

                        @foreach ($paginatedItems as $index => $item)

                            @php
                                $rowClass = match ($item['tracking_status']) {
                                    'OVERDUE' => 'bg-red-50',
                                    'PARTIAL' => 'bg-amber-50',
                                    default => 'bg-white',
                                };

                                $badgeClass = match ($item['tracking_status']) {
                                    'OVERDUE' => 'bg-red-600 text-white',
                                    'PARTIAL' => 'bg-amber-400 text-slate-950',
                                    default => 'bg-emerald-600 text-white',
                                };

                                $displayDocumentNo = $item['source_type'] === 'DM'
                                    ? str_replace('/ADM/', '/DM/', $item['document_no'])
                                    : $item['document_no'];
                            @endphp

                            <tr class="{{ $rowClass }} transition hover:brightness-95">

                                <td class="px-4 py-4 font-semibold text-slate-500">
                                    {{ $startItem + $index }}
                                </td>

                                <td class="px-4 py-4">
                                    <span class="rounded-md bg-slate-800 px-2 py-1 text-xs font-black text-white">
                                        {{ $item['source_type'] }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-4 font-black text-slate-800">
                                    {{ $displayDocumentNo }}
                                </td>

                                <td class="px-4 py-4 font-medium text-slate-700">
                                    {{ $item['supplier'] }}
                                </td>

                                <td class="px-4 py-4">
                                    <div class="font-bold text-slate-800">
                                        {{ $item['item_name'] }}
                                    </div>

                                    <div class="mt-1 text-xs text-slate-500">
                                        {{ $item['item_code'] }} · {{ $item['uom'] }}
                                    </div>
                                </td>

                                <td class="px-4 py-4 text-right font-semibold tabular-nums">
                                    {{ number_format($item['ordered_qty'], 2) }}
                                </td>

                                <td class="px-4 py-4 text-right font-semibold tabular-nums text-slate-600">
                                    {{ number_format($item['received_qty'], 2) }}
                                </td>

                                <td class="px-4 py-4 text-right text-lg font-black tabular-nums text-slate-900">
                                    {{ number_format($item['outstanding_qty'], 2) }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-700">
                                    {{ $item['expected_delivery_date']
                                        ? \Illuminate\Support\Carbon::parse($item['expected_delivery_date'])->format('d M Y')
                                        : '—' }}
                                </td>

                                <td class="px-4 py-4 text-center">
                                    <span class="{{ $badgeClass }} inline-block min-w-24 rounded-full px-3 py-2 text-xs font-black tracking-wide">
                                        {{ str_replace('_', ' ', $item['tracking_status']) }}
                                    </span>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="px-6 py-20 text-center">
                <div class="text-xl font-bold text-slate-700">
                    No Outstanding Purchase Items
                </div>

                <p class="mt-2 text-sm text-slate-500">
                    All monitored purchasing items have been completed.
                </p>
            </div>

        @endif

        {{-- NEXUS STANDARD PAGINATION --}}
        @if ($totalItems > 0)

            <div class="flex flex-col gap-4 border-t border-slate-200 bg-slate-50 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">

                {{-- RESULT INFORMATION --}}
                <div class="text-sm font-medium text-slate-600">
                    Showing
                    <span class="font-bold text-slate-900">{{ $startItem }}</span>
                    to
                    <span class="font-bold text-slate-900">{{ $endItem }}</span>
                    of
                    <span class="font-bold text-slate-900">{{ $totalItems }}</span>
                    results
                </div>

                <div class="flex flex-wrap items-center gap-4">

                    {{-- PER PAGE --}}
                    <div class="flex items-center gap-2">
                        <label class="whitespace-nowrap text-sm font-medium text-slate-600">
                            Per page
                        </label>

                        <select
                            wire:model.live="perPage"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>

                    {{-- PAGE NAVIGATION --}}
                    <div class="flex items-center gap-1">

                        <button
                            type="button"
                            wire:click="previousPage"
                            @disabled($currentPage <= 1)
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Previous
                        </button>

                        @for ($page = 1; $page <= $totalPages; $page++)

                            <button
                                type="button"
                                wire:click="goToPage({{ $page }})"
                                @class([
                                    'min-w-9 rounded-lg border px-3 py-2 text-sm font-bold transition',
                                    'border-blue-900 bg-blue-900 text-white shadow-sm' => $currentPage === $page,
                                    'border-slate-300 bg-white text-slate-700 hover:bg-slate-100' => $currentPage !== $page,
                                ])
                            >
                                {{ $page }}
                            </button>

                        @endfor

                        <button
                            type="button"
                            wire:click="nextPage"
                            @disabled($currentPage >= $totalPages)
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Next
                        </button>

                    </div>

                </div>

            </div>

        @endif


        </div>

        {{-- ========================================================= --}}
        {{-- STATUS LEGEND AND FOOTER --}}
        {{-- ========================================================= --}}

        <div class="flex flex-col justify-between gap-4 rounded-xl bg-slate-900 px-5 py-4 text-white md:flex-row md:items-center">

            <div class="flex flex-wrap items-center gap-5 text-xs font-bold">

                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full bg-red-500"></span>
                    OVERDUE
                </div>

                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full bg-amber-400"></span>
                    PARTIAL
                </div>

                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full bg-emerald-500"></span>
                    ON TRACK
                </div>

            </div>

            <div class="text-xs text-slate-300">
                Manual Pagination · Data Refresh: 30s

                <span class="mx-2 text-slate-600">|</span>

                Nexus 2.0
            </div>

        </div>

    </div>
</x-filament-panels::page>