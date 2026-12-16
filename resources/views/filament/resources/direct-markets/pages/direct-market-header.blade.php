@php
    /*
    |--------------------------------------------------------------------------
    | Direct Market Header - Status Configuration
    |--------------------------------------------------------------------------
    | UI only. Does not modify document status or business workflow.
    */

    $status = strtoupper(trim((string) ($record?->status ?? 'DRAFT')));

    $statusLabel = match ($status) {
        'APPROVED' => 'APPROVED',
        'REJECTED' => 'REJECTED',
        'SUBMITTED' => 'SUBMITTED',
        'CANCELLED' => 'CANCELLED',
        'CLOSED' => 'CLOSED',
        default => 'DRAFT',
    };

    $badgeConfig = match ($status) {
        'APPROVED' => [
            'title' => 'APPROVAL COMPLETED',
            'label' => 'APPROVED',
            'class' => 'bg-green-800 border-green-600',
            'icon' => 'approved',
        ],

        'REJECTED' => [
            'title' => 'APPROVAL REJECTED',
            'label' => 'REJECTED',
            'class' => 'bg-red-800 border-red-600',
            'icon' => 'rejected',
        ],

        'DRAFT' => [
            'title' => 'DOCUMENT STATUS',
            'label' => 'DRAFT',
            'class' => 'bg-slate-700 border-slate-500',
            'icon' => 'draft',
        ],

        'SUBMITTED' => [
            'title' => 'AWAITING APPROVAL',
            'label' => 'SUBMITTED',
            'class' => 'bg-amber-700 border-amber-500',
            'icon' => 'draft',
        ],

        'CANCELLED' => [
            'title' => 'DOCUMENT STATUS',
            'label' => 'CANCELLED',
            'class' => 'bg-red-900 border-red-700',
            'icon' => 'rejected',
        ],

        'CLOSED' => [
            'title' => 'DOCUMENT STATUS',
            'label' => 'CLOSED',
            'class' => 'bg-blue-800 border-blue-600',
            'icon' => 'approved',
        ],

        default => [
            'title' => 'DOCUMENT STATUS',
            'label' => $statusLabel,
            'class' => 'bg-slate-700 border-slate-500',
            'icon' => 'draft',
        ],
    };
@endphp

<div class="overflow-hidden rounded-xl border border-slate-200 shadow-sm">
    <div
        class="relative flex flex-col justify-between gap-5 overflow-hidden px-6 py-5 sm:flex-row sm:items-center"
        style="background: linear-gradient(110deg, #102B55 0%, #173F7C 58%, #302F91 100%);"
    >

        {{-- BACKGROUND DECORATION - NEXUS STANDARD --}}
        <div
            aria-hidden="true"
            style="
                position:absolute;
                inset:0;
                overflow:hidden;
                pointer-events:none;
                opacity:.10;
            "
        >
            <div style="
                position:absolute;
                width:250px;
                height:250px;
                right:70px;
                top:-135px;
                border:26px solid #FFFFFF;
                border-radius:50%;
            "></div>

            <div style="
                position:absolute;
                width:210px;
                height:210px;
                right:-55px;
                bottom:-145px;
                border:24px solid #FFFFFF;
                border-radius:50%;
            "></div>
        </div>    

        {{-- Document Information --}}
        <div class="relative z-10 flex min-w-0 items-center gap-4">

            {{-- Document Icon --}}
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-white/25 bg-white/10">
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-8 w-8 text-white"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.7"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M8 5h8m-8 4h8m-8 4h5m-7 8h12a2 2 0 002-2V7l-5-5H6a2 2 0 00-2 2v15a2 2 0 002 2z"
                    />
                </svg>
            </div>

            {{-- Document Title and Number --}}
            <div class="min-w-0">
                <div class="text-xl font-bold tracking-tight text-white sm:text-2xl">
                    Direct Market
                </div>

                <div class="mt-1 break-all text-sm font-semibold tracking-wide text-blue-100 sm:text-base">
                    {{ $record?->dm_no ?? '-' }}
                </div>

                <p class="mt-2 text-xs text-blue-100/90 sm:text-sm">
                    View Direct Market information, requested items, and approval status.
                </p>
            </div>
        </div>

        {{-- Document Status Badge --}}
        <div class="relative z-10 flex w-full shrink-0 items-center sm:w-auto sm:justify-end">

            <div
                class="inline-flex min-w-[245px] items-center overflow-hidden rounded-xl border text-white shadow-md {{ $badgeConfig['class'] }}"
            >

                {{-- Status Icon --}}
                <div class="flex h-[76px] w-[82px] shrink-0 items-center justify-center">

                    @if ($badgeConfig['icon'] === 'approved')

                        {{-- Approved Icon --}}
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-11 w-11"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M8 3h8l4 4v14H4V5a2 2 0 012-2h2zm1 10l2 2 5-5"
                            />
                        </svg>

                    @elseif ($badgeConfig['icon'] === 'rejected')

                        {{-- Rejected Icon --}}
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-11 w-11"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M8 3h8l4 4v14H4V5a2 2 0 012-2h2z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 10l6 6m0-6l-6 6"
                            />
                        </svg>

                    @else

                        {{-- Draft / General Document Icon --}}
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-11 w-11"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M8 3h8l4 4v14H4V5a2 2 0 012-2h2zm1 7h6m-6 4h6m-6 4h4"
                            />
                        </svg>

                    @endif

                </div>

                {{-- Vertical Divider --}}
                <div class="h-14 w-px shrink-0 bg-white/40"></div>

                {{-- Status Text --}}
                <div class="min-w-0 flex-1 px-4 py-3">

                    <div class="text-[10px] font-bold tracking-[1.2px] text-white/85">
                        {{ $badgeConfig['title'] }}
                    </div>

                    <div class="mt-1 text-xl font-extrabold leading-tight tracking-wide text-white">
                        {{ $badgeConfig['label'] }}
                    </div>

                </div>

            </div>

        </div>

    </div>
</div>