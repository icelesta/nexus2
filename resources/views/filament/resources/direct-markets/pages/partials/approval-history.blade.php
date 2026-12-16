@php
    $steps = collect($steps ?? [])
        ->sortBy('approval_level')
        ->values();
@endphp

<div style="
    overflow:hidden;
    width:100%;
    border:1px solid #DCE3ED;
    border-radius:12px;
    background:#FFFFFF;
    box-shadow:0 2px 6px rgba(15,42,85,.07);
">

    {{-- SECTION HEADER --}}
    <div style="
        display:flex;
        align-items:center;
        gap:12px;
        padding:11px 18px;
        min-height:58px;
        background:linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    ">
        <div style="
            display:flex;
            align-items:center;
            justify-content:center;
            width:38px;
            height:38px;
            flex:0 0 38px;
            border:1px solid rgba(255,255,255,.25);
            border-radius:9px;
            background:rgba(255,255,255,.10);
        ">
            <svg xmlns="http://www.w3.org/2000/svg"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="white"
                 stroke-width="1.8"
                 style="width:25px;height:25px;">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 12.75 11.25 15 15 9.75"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 3.75 19.5 6v5.25c0 4.5-3.15 7.5-7.5 9-4.35-1.5-7.5-4.5-7.5-9V6L12 3.75Z"/>
            </svg>
        </div>

        <div>
            <div style="
                color:#FFFFFF;
                font-size:15px;
                font-weight:800;
                line-height:1.4;
            ">
                Approval History
            </div>

            <div style="
                margin-top:2px;
                color:#DBEAFE;
                font-size:11px;
                line-height:1.4;
            ">
                Approval activity and decision history for this Direct Market.
            </div>
        </div>
    </div>

    {{-- APPROVAL ROWS --}}
    @forelse ($steps as $step)

        @php
            $status = strtoupper((string) ($step->status ?? 'PENDING'));

            $statusConfig = match ($status) {
                'APPROVED' => [
                    'label' => 'APPROVED',
                    'background' => '#DCFCE7',
                    'color' => '#15803D',
                    'border' => '#86EFAC',
                    'icon' => '✓',
                ],
                'REJECTED' => [
                    'label' => 'REJECTED',
                    'background' => '#FEE2E2',
                    'color' => '#B91C1C',
                    'border' => '#FCA5A5',
                    'icon' => '✕',
                ],
                default => [
                    'label' => 'PENDING',
                    'background' => '#FEF3C7',
                    'color' => '#B45309',
                    'border' => '#FCD34D',
                    'icon' => '◷',
                ],
            };
        @endphp

        <div style="
            display:flex;
            align-items:center;
            gap:14px;
            flex-wrap:wrap;
            padding:13px 16px;
            border-bottom:1px solid #E5EAF1;
            background:#FFFFFF;
        ">

            {{-- STATUS ICON --}}
            <div style="
                display:flex;
                align-items:center;
                justify-content:center;
                width:30px;
                height:30px;
                flex:0 0 30px;
                border-radius:50%;
                background:{{ $statusConfig['background'] }};
                color:{{ $statusConfig['color'] }};
                font-size:15px;
                font-weight:800;
            ">
                {{ $statusConfig['icon'] }}
            </div>

            {{-- LEVEL / ROLE --}}
            <div style="width:135px;flex:0 0 135px;">
                <div style="font-size:12px;font-weight:800;color:#173F7C;">
                    Approval Level {{ $step->approval_level }}
                </div>

                <div style="margin-top:3px;font-size:11px;color:#6B7280;">
                    {{ $step->role_name ?? '-' }}
                </div>
            </div>

            {{-- DATE --}}
            <div style="
                width:145px;
                flex:0 0 145px;
                padding-left:12px;
                border-left:1px solid #E5E7EB;
            ">
                <div style="font-size:10px;color:#9CA3AF;font-weight:700;">
                    DATE
                </div>

                <div style="margin-top:4px;font-size:11px;color:#374151;">
                    {{ $step->acted_at?->format('d M Y H:i') ?? '-' }}
                </div>
            </div>

            {{-- APPROVER --}}
            <div style="
                width:145px;
                flex:0 0 145px;
                padding-left:12px;
                border-left:1px solid #E5E7EB;
            ">
                <div style="font-size:10px;color:#9CA3AF;font-weight:700;">
                    BY
                </div>

                <div style="
                    margin-top:4px;
                    font-size:11px;
                    color:#374151;
                    overflow-wrap:anywhere;
                ">
                    {{ $step->approver?->name ?? ($status === 'PENDING' ? 'Waiting for approval' : '-') }}
                </div>
            </div>

            {{-- REMARKS --}}
            <div style="
                min-width:120px;
                flex:1;
                padding-left:12px;
                border-left:1px solid #E5E7EB;
            ">
                <div style="font-size:10px;color:#9CA3AF;font-weight:700;">
                    REMARKS
                </div>

                <div style="
                    margin-top:4px;
                    font-size:11px;
                    color:#374151;
                    overflow-wrap:anywhere;
                ">
                    {{ $step->remarks ?: '-' }}
                </div>
            </div>

            {{-- STATUS BADGE --}}
            <div style="flex:0 0 auto;">
                <span style="
                    display:inline-flex;
                    align-items:center;
                    padding:5px 10px;
                    border:1px solid {{ $statusConfig['border'] }};
                    border-radius:999px;
                    background:{{ $statusConfig['background'] }};
                    color:{{ $statusConfig['color'] }};
                    font-size:10px;
                    font-weight:800;
                    letter-spacing:.04em;
                    white-space:nowrap;
                ">
                    {{ $statusConfig['label'] }}
                </span>
            </div>

        </div>

    @empty

        <div style="
            padding:24px 16px;
            background:#FFFFFF;
            color:#6B7280;
            font-size:12px;
            text-align:center;
        ">
            No approval history available.
        </div>

    @endforelse

</div>