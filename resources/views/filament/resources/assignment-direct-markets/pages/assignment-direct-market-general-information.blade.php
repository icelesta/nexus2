<div style="overflow:hidden;border:1px solid #DCE3ED;border-radius:12px;background:#FFFFFF;box-shadow:0 2px 6px rgba(15,42,85,.07);">

    @php
        $formatDate = fn ($value) => filled($value)
            ? \Illuminate\Support\Carbon::parse($value)->format('d M Y')
            : '-';

        $materialType = match ((string) $record->directMarket?->material_type) {
            'PRODUCT' => 'Product',
            'SERVICES' => 'Services',
            default => $record->directMarket?->material_type ?: '-',
        };

        $assignmentInformation = [
            ['DM No.', data_get($record, 'directMarket.dm_no') ?: '-'],
            ['Assignment Date', $formatDate($record->assigned_at)],
            ['Currency', data_get($record, 'directMarket.currency.display_name') ?: '-'],
            ['Material Type', $materialType],
            ['Request Date', $formatDate($record->request_date)],
            ['Required Date', $formatDate($record->required_date)],
            ['Assigned By', data_get($record, 'assignedBy.name') ?: '-'],
            ['Allocation Journal (COA)', data_get($record, 'directMarket.allocationJournal.display_name') ?: '-'],
        ];

        $organizationInformation = [
            ['Branch', data_get($record, 'branch.branch_name') ?: '-'],
            ['Department', data_get($record, 'department.department_name') ?: '-'],
            ['Cost Center', data_get($record, 'costCenter.cost_center_name') ?: '-'],
            ['Requester', data_get($record, 'requester.name') ?: '-'],
            ['Assigned By', data_get($record, 'assignedBy.name') ?: '-'],
            ['Remarks', data_get($record, 'directMarket.remarks') ?: '-'],
        ];
    @endphp

    <style>
        .adm-general-panels {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 14px;
            padding: 12px;
        }

        .adm-general-panel {
            min-width: 0;
            overflow: hidden;
            border: 1px solid #DCE3ED;
            border-radius: 10px;
            background: #FFFFFF;
            box-shadow: 0 1px 3px rgba(15, 42, 85, 0.06);
        }

        .adm-general-panel-header {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 38px;
            padding: 8px 14px;
            background: linear-gradient(90deg, #E5EFFD 0%, #DCE8FA 100%);
            border-bottom: 1px solid #D5E2F5;
        }

        .adm-general-panel-title {
            margin: 0;
            color: #17345F;
            font-size: 13px;
            font-weight: 800;
            line-height: 1.3;
        }

        .adm-general-panel-body {
            padding: 8px 14px 10px;
        }

        .adm-general-row {
            display: grid;
            grid-template-columns: minmax(0, 220px) 12px minmax(0, 1fr);
            align-items: start;
            gap: 5px;
            min-height: 21px;
            padding: 2px;
            font-size: 12px;
            line-height: 1.45;
        }

        .adm-general-label {
            color: #263449;
            font-weight: 700;
        }

        .adm-general-colon {
            color: #4B5563;
            text-align: center;
        }

        .adm-general-value {
            min-width: 0;
            color: #263449;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        @media (max-width: 767px) {
            .adm-general-panels {
                grid-template-columns: minmax(0, 1fr);
            }

            .adm-general-row {
                grid-template-columns: minmax(0, 125px) 12px minmax(0, 1fr);
            }
        }
    </style>

    {{-- GENERAL INFORMATION HEADER --}}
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
            <x-heroicon-o-information-circle
                style="width:25px;height:25px;color:#FFFFFF;"
            />
        </div>

        <div>
            <div style="font-size:15px;font-weight:800;color:#FFFFFF;line-height:1.4;">
                General Information
            </div>

            <div style="font-size:11px;color:#DBEAFE;line-height:1.4;">
                Assignment Direct Market document information.
            </div>
        </div>

    </div>

    {{-- TWO INFORMATION PANELS --}}
    <div class="adm-general-panels">

        {{-- ASSIGNMENT INFORMATION --}}
        <section class="adm-general-panel">

            <div class="adm-general-panel-header">
                <x-heroicon-o-clipboard-document-list
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="adm-general-panel-title">
                    Assignment Information
                </h3>
            </div>

            <div class="adm-general-panel-body">

                @foreach ($assignmentInformation as [$label, $value])
                    <div class="adm-general-row">
                        <div class="adm-general-label">{{ $label }}</div>
                        <div class="adm-general-colon">:</div>
                        <div class="adm-general-value">{{ $value }}</div>
                    </div>
                @endforeach

            </div>
        </section>

        {{-- ORGANIZATION INFORMATION --}}
        <section class="adm-general-panel">

            <div class="adm-general-panel-header">
                <x-heroicon-o-building-office-2
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="adm-general-panel-title">
                    Organization Information
                </h3>
            </div>

            <div class="adm-general-panel-body">

                @foreach ($organizationInformation as [$label, $value])
                    <div class="adm-general-row">
                        <div class="adm-general-label">{{ $label }}</div>
                        <div class="adm-general-colon">:</div>
                        <div class="adm-general-value">{{ $value }}</div>
                    </div>
                @endforeach

            </div>
        </section>

    </div>
</div>