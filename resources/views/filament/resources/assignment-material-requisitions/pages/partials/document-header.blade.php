@php
    $status = strtolower((string) $record->status);

    $statusTheme = match ($status) {
        'draft' => [
            'background' => '#E5E7EB',
            'color' => '#374151',
            'border' => '#D1D5DB',
        ],
        'submitted' => [
            'background' => '#DBEAFE',
            'color' => '#1D4ED8',
            'border' => '#93C5FD',
        ],
        'approved', 'completed' => [
            'background' => '#DCFCE7',
            'color' => '#15803D',
            'border' => '#86EFAC',
        ],
        'cancelled', 'rejected' => [
            'background' => '#FEE2E2',
            'color' => '#B91C1C',
            'border' => '#FCA5A5',
        ],
        default => [
            'background' => '#F3F4F6',
            'color' => '#4B5563',
            'border' => '#D1D5DB',
        ],
    };
@endphp

<div
    style="
        margin-bottom: 20px;
        overflow: hidden;
        border: 1px solid #173F7C;
        border-radius: 14px;
        background: linear-gradient(110deg, #102B55 0%, #173F7C 58%, #302F91 100%);
        box-shadow: 0 4px 12px rgba(15, 42, 85, 0.12);
    "
>
    <div
        style="
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            padding: 22px 26px;
        "
    >
        <div style="min-width: 0;">
            <div
                style="
                    margin-bottom: 7px;
                    color: #BFDBFE;
                    font-size: 10px;
                    font-weight: 700;
                    letter-spacing: 2px;
                    text-transform: uppercase;
                "
            >
                Assignment Material Requisition
            </div>

            <div
                style="
                    color: #FFFFFF;
                    font-size: 26px;
                    font-weight: 800;
                    line-height: 1.25;
                    letter-spacing: 0.4px;
                    overflow-wrap: anywhere;
                "
            >
                {{ $record->document_no }}
            </div>

            <div
                style="
                    margin-top: 10px;
                    color: #DBEAFE;
                    font-size: 12px;
                "
            >
                Document Date:
                <span style="color: #FFFFFF; font-weight: 600;">
                    {{ optional($record->document_date)->format('d M Y') ?? '-' }}
                </span>
            </div>
        </div>

        <div style="flex-shrink: 0;">
            <div
                style="
                    margin-bottom: 6px;
                    color: #BFDBFE;
                    font-size: 9px;
                    font-weight: 700;
                    letter-spacing: 1.5px;
                    text-align: right;
                    text-transform: uppercase;
                "
            >
                Document Status
            </div>

            <span
                style="
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    min-width: 105px;
                    padding: 8px 15px;
                    border: 1px solid {{ $statusTheme['border'] }};
                    border-radius: 999px;
                    background: {{ $statusTheme['background'] }};
                    color: {{ $statusTheme['color'] }};
                    font-size: 11px;
                    font-weight: 800;
                    letter-spacing: 0.7px;
                "
            >
                {{ strtoupper($record->status) }}
            </span>
        </div>
    </div>
</div>