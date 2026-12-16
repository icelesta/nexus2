@php
    $formatDate = fn ($value) => filled($value)
        ? \Illuminate\Support\Carbon::parse($value)->format('d M Y')
        : '-';

    $materialType = match ((string) $record->material_type) {
        'PRODUCT' => 'Product',
        'SERVICES' => 'Services',
        default => '-',
    };

    $requestInformation = [
        ['Request Date', $formatDate($record->request_date)],
        ['Required Date', $formatDate($record->required_date)],
        ['Requester', data_get($record, 'requester.name') ?: '-'],
        ['Currency', data_get($record, 'currency.display_name') ?: '-'],
        ['Material Type', $materialType],
        ['Allocation Journal (COA)', data_get($record, 'allocationJournal.display_name') ?: '-'],
        ['Remarks', $record->remarks ?: '-'],
    ];

    $organizationInformation = [
        ['Company', data_get($record, 'company.company_name') ?: '-'],
        ['Business Unit', data_get($record, 'businessUnit.business_unit_name') ?: '-'],
        ['Branch', data_get($record, 'branch.branch_name') ?: '-'],
        ['Department', data_get($record, 'department.department_name') ?: '-'],
        ['Cost Center', data_get($record, 'costCenter.cost_center_name') ?: '-'],
        ['Warehouse', data_get($record, 'warehouse.warehouse_name') ?: '-'],
        ['DM Number', $record->dm_no ?: '-'],
    ];
@endphp

<style>
    .dm-general-panels {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 14px;
        padding: 12px;
    }

    .dm-general-panel {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 10px;
        background: #FFFFFF;
        box-shadow: 0 1px 3px rgba(15,42,85,.06);
    }

    .dm-general-panel-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 38px;
        padding: 8px 14px;
        background: linear-gradient(90deg,#E5EFFD 0%,#DCE8FA 100%);
        border-bottom: 1px solid #D5E2F5;
    }

    .dm-general-panel-title {
        margin: 0;
        color: #17345F;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.3;
    }

    .dm-general-panel-body {
        padding: 8px 14px 10px;
    }

    .dm-general-row {
        display: grid;
        grid-template-columns: minmax(0,220px) 12px minmax(0,1fr);
        align-items: start;
        gap: 5px;
        min-height: 21px;
        padding: 2px;
        font-size: 12px;
        line-height: 1.45;
    }

    .dm-general-label {
        color: #263449;
        font-weight: 700;
    }

    .dm-general-colon {
        color: #4B5563;
        text-align: center;
    }

    .dm-general-value {
        min-width: 0;
        color: #263449;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    @media (max-width: 767px) {
        .dm-general-panels {
            grid-template-columns: minmax(0,1fr);
        }

        .dm-general-row {
            grid-template-columns: minmax(0,125px) 12px minmax(0,1fr);
        }
    }
</style>

<div style="overflow:hidden;border:1px solid #DCE3ED;border-radius:12px;background:#FFFFFF;box-shadow:0 2px 6px rgba(15,42,85,.07);">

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
                Direct Market document information.
            </div>
        </div>
    </div>

    <div class="dm-general-panels">

        {{-- REQUEST INFORMATION --}}
        <section class="dm-general-panel">
            <div class="dm-general-panel-header">
                <x-heroicon-o-clipboard-document-list
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="dm-general-panel-title">
                    Request Information
                </h3>
            </div>

            <div class="dm-general-panel-body">
                @foreach ($requestInformation as [$label, $value])
                    <div class="dm-general-row">
                        <div class="dm-general-label">{{ $label }}</div>
                        <div class="dm-general-colon">:</div>
                        <div class="dm-general-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ORGANIZATION INFORMATION --}}
        <section class="dm-general-panel">
            <div class="dm-general-panel-header">
                <x-heroicon-o-building-office-2
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="dm-general-panel-title">
                    Organization Information
                </h3>
            </div>

            <div class="dm-general-panel-body">
                @foreach ($organizationInformation as [$label, $value])
                    <div class="dm-general-row">
                        <div class="dm-general-label">{{ $label }}</div>
                        <div class="dm-general-colon">:</div>
                        <div class="dm-general-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </section>

    </div>
</div>