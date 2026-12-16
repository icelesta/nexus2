@php
    $formatDate = fn ($value) => filled($value)
        ? \Illuminate\Support\Carbon::parse($value)->format('d M Y')
        : '-';

    $priority = filled($record->priority)
        ? ucfirst((string) $record->priority)
        : '-';

    $priorityStyle = match (strtolower($priority)) {
        'high', 'urgent', 'critical' => 'background:#FEE2E2;color:#B91C1C;',
        'low' => 'background:#DCFCE7;color:#15803D;',
        'medium' => 'background:#FEF3C7;color:#B45309;',
        default => 'background:#F3F4F6;color:#4B5563;',
    };

    $materialType = match ((string) $record->material_type) {
        'PRODUCT' => 'Product',
        'SERVICES' => 'Services',
        default => $record->material_type ?: '-',
    };

    $requestInformation = [
        ['Request Date', $formatDate($record->request_date)],
        ['Required Date', $formatDate($record->required_date)],
        ['Priority', $priority],
        ['Requester', data_get($record, 'requester.name') ?: '-'],
        ['Material Type', $materialType ?: '-'],
        ['Allocation Journal (COA)', data_get($record, 'allocationJournal.display_name') ?: '-'],
        ['Remarks', $record->remarks ?: '-'],
    ];

    $organizationInformation = [
        ['Company', data_get($record, 'company.company_name') ?: '-'],
        ['Business Unit', data_get($record, 'businessUnit.business_unit_name') ?: '-'],
        ['Branch', data_get($record, 'branch.branch_name') ?: '-'],
        ['Department', data_get($record, 'department.department_name') ?: '-'],
        ['Section', data_get($record, 'section.section_name') ?: '-'],
        ['Cost Center', data_get($record, 'costCenter.cost_center_name') ?: '-'],
        ['Warehouse', data_get($record, 'warehouse.warehouse_name') ?: '-'],
        ['Currency', data_get($record, 'currency.currency_code') ?: '-'],
    ];
@endphp

<style>
    .mr-general-panels {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 14px;
        padding: 12px;
    }

    .mr-general-panel {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 10px;
        background: #FFFFFF;
        box-shadow: 0 1px 3px rgba(15, 42, 85, 0.06);
    }

    .mr-general-panel-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 38px;
        padding: 8px 14px;
        background: linear-gradient(90deg, #E5EFFD 0%, #DCE8FA 100%);
        border-bottom: 1px solid #D5E2F5;
    }

    .mr-general-panel-title {
        margin: 0;
        color: #17345F;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.3;
    }

    .mr-general-panel-body {
        padding: 8px 14px 10px;
    }

    .mr-general-row {
        display: grid;
        grid-template-columns: minmax(0, 220px) 12px minmax(0, 1fr);
        align-items: start;
        gap: 5px;
        min-height: 21px;
        padding: 2px 2px;
        font-size: 12px;
        line-height: 1.45;
    }

    .mr-general-label {
        color: #263449;
        font-weight: 700;
    }

    .mr-general-colon {
        color: #4B5563;
        text-align: center;
    }

    .mr-general-value {
        min-width: 0;
        color: #263449;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .mr-general-priority {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 5px;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.4;
    }

    @media (max-width: 767px) {
        .mr-general-panels {
            grid-template-columns: minmax(0, 1fr);
        }

        .mr-general-row {
            grid-template-columns: minmax(0, 125px) 12px minmax(0, 1fr);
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
                Material Requisition document information.
            </div>
        </div>

    </div>

    {{-- TWO SIDE-BY-SIDE PANELS --}}
    <div class="mr-general-panels">

        {{-- REQUEST INFORMATION --}}
        <section class="mr-general-panel">

            <div class="mr-general-panel-header">

                <x-heroicon-o-clipboard-document-list
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="mr-general-panel-title">
                    Request Information
                </h3>

            </div>

            <div class="mr-general-panel-body">

                @foreach ($requestInformation as [$label, $value])
                    <div class="mr-general-row">

                        <div class="mr-general-label">
                            {{ $label }}
                        </div>

                        <div class="mr-general-colon">:</div>

                        <div class="mr-general-value">

                            @if ($label === 'Priority' && $value !== '-')
                                <span
                                    class="mr-general-priority"
                                    style="{{ $priorityStyle }}"
                                >
                                    {{ $value }}
                                </span>
                            @else
                                {{ $value }}
                            @endif

                        </div>

                    </div>
                @endforeach

            </div>
        </section>

        {{-- ORGANIZATION INFORMATION --}}
        <section class="mr-general-panel">

            <div class="mr-general-panel-header">

                <x-heroicon-o-building-office-2
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="mr-general-panel-title">
                    Organization Information
                </h3>

            </div>

            <div class="mr-general-panel-body">

                @foreach ($organizationInformation as [$label, $value])
                    <div class="mr-general-row">

                        <div class="mr-general-label">
                            {{ $label }}
                        </div>

                        <div class="mr-general-colon">:</div>

                        <div class="mr-general-value">
                            {{ $value }}
                        </div>

                    </div>
                @endforeach

            </div>
        </section>

    </div>
</div>