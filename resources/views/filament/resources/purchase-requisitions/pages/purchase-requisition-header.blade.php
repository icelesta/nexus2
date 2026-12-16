@php
    /*
    |--------------------------------------------------------------------------
    | MATERIAL REQUISITION DOCUMENT HEADER
    |--------------------------------------------------------------------------
    | Visual-only status treatment. The source status is not modified.
    */

    $status = strtoupper(trim((string) $record->status));

    $statusDescription = match ($status) {
        'DRAFT' => 'DOCUMENT IN PREPARATION',
        'SUBMITTED' => 'AWAITING APPROVAL',
        'APPROVED' => 'APPROVAL COMPLETED',
        'REJECTED' => 'DOCUMENT REJECTED',
        'CANCELLED' => 'DOCUMENT CANCELLED',
        'CLOSED' => 'DOCUMENT CLOSED',
        default => 'DOCUMENT STATUS',
    };

    $statusTheme = match ($status) {
        'DRAFT' => [
            'background' => '#374151',
            'border' => 'rgba(255,255,255,.22)',
            'description' => '#E5E7EB',
            'icon' => '#FFFFFF',
        ],
        'SUBMITTED' => [
            'background' => '#1D4ED8',
            'border' => 'rgba(191,219,254,.45)',
            'description' => '#DBEAFE',
            'icon' => '#FFFFFF',
        ],
        'APPROVED' => [
            'background' => '#166534',
            'border' => 'rgba(187,247,208,.45)',
            'description' => '#DCFCE7',
            'icon' => '#FFFFFF',
        ],
        'REJECTED' => [
            'background' => '#B91C1C',
            'border' => 'rgba(254,202,202,.55)',
            'description' => '#FEE2E2',
            'icon' => '#FFFFFF',
        ],
        'CANCELLED' => [
            'background' => '#7F1D1D',
            'border' => 'rgba(254,202,202,.45)',
            'description' => '#FECACA',
            'icon' => '#FFFFFF',
        ],
        'CLOSED' => [
            'background' => '#1E3A5F',
            'border' => 'rgba(191,219,254,.40)',
            'description' => '#DBEAFE',
            'icon' => '#FFFFFF',
        ],
        default => [
            'background' => '#4B5563',
            'border' => 'rgba(255,255,255,.25)',
            'description' => '#F3F4F6',
            'icon' => '#FFFFFF',
        ],
    };
@endphp

<div style="
    position:relative;
    overflow:hidden;
    width:100%;
    box-sizing:border-box;
    border:1px solid rgba(23,63,124,.30);
    border-radius:12px;
    padding:22px 26px;
    background:linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    box-shadow:0 3px 8px rgba(15,42,85,.12);
">

    {{-- SUBTLE BACKGROUND DECORATION --}}
    <div aria-hidden="true" style="
        position:absolute;
        inset:0;
        overflow:hidden;
        pointer-events:none;
        opacity:.10;
    ">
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

    <div style="
        position:relative;
        z-index:1;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:24px;
        flex-wrap:wrap;
    ">

        {{-- DOCUMENT IDENTITY --}}
        <div style="
            display:flex;
            align-items:center;
            gap:18px;
            min-width:0;
            flex:1 1 420px;
        ">

            <div style="
                display:flex;
                align-items:center;
                justify-content:center;
                width:58px;
                height:58px;
                flex:0 0 58px;
                border:1px solid rgba(255,255,255,.25);
                border-radius:11px;
                background:rgba(255,255,255,.10);
            ">
                <x-heroicon-o-document-text
                    style="width:36px;height:36px;color:#FFFFFF;"
                />
            </div>

            <div style="min-width:0;">
                <div style="
                    color:#FFFFFF;
                    font-size:21px;
                    font-weight:800;
                    line-height:1.3;
                    letter-spacing:-.02em;
                ">
                    Material Requisition
                </div>

                <div style="
                    margin-top:4px;
                    color:#DBEAFE;
                    font-size:17px;
                    font-weight:700;
                    line-height:1.4;
                    overflow-wrap:anywhere;
                ">
                    {{ $record->pr_no }}
                </div>

                <div style="
                    margin-top:5px;
                    color:rgba(219,234,254,.92);
                    font-size:12px;
                    line-height:1.5;
                ">
                    View purchase requisition information, requested items,
                    approval status, and document history.
                </div>
            </div>

        </div>

        {{-- DYNAMIC DOCUMENT STATUS --}}
        <div style="
            display:flex;
            align-items:center;
            gap:14px;
            flex:0 0 auto;
            min-width:245px;
            max-width:100%;
            box-sizing:border-box;
            padding:13px 17px;
            border:1px solid {{ $statusTheme['border'] }};
            border-radius:11px;
            background:{{ $statusTheme['background'] }};
            box-shadow:0 3px 8px rgba(0,0,0,.13);
        ">

            <div style="
                display:flex;
                align-items:center;
                justify-content:center;
                flex:0 0 52px;
                width:52px;
                height:52px;
                border-right:1px solid rgba(255,255,255,.35);
                padding-right:13px;
                box-sizing:content-box;
            ">
                <x-heroicon-o-document-check
                    style="width:42px;height:42px;color:{{ $statusTheme['icon'] }};"
                />
            </div>

            <div style="min-width:0;">
                <div style="
                    color:{{ $statusTheme['description'] }};
                    font-size:10px;
                    font-weight:800;
                    letter-spacing:.10em;
                    line-height:1.5;
                ">
                    {{ $statusDescription }}
                </div>

                <div style="
                    margin-top:3px;
                    color:#FFFFFF;
                    font-size:21px;
                    font-weight:900;
                    letter-spacing:.025em;
                    line-height:1.25;
                    overflow-wrap:anywhere;
                ">
                    {{ $status }}
                </div>
            </div>

        </div>

    </div>
</div>