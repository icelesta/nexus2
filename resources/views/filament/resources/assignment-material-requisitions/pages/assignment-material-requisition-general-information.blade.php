@php
    $formatDate = fn ($value) => filled($value)
        ? \Illuminate\Support\Carbon::parse($value)->format('d M Y')
        : '-';

    $formatStatus = fn ($value) => filled($value)
        ? str_replace(
            'Po',
            'PO',
            ucwords(strtolower(str_replace(['_', '-'], ' ', (string) $value)))
        )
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

    $assignmentStatus = $formatStatus($record->status);

    $assignmentStatusStyle = match (strtolower($assignmentStatus)) {
        'approved', 'completed', 'received' => 'background:#DCFCE7;color:#15803D;',
        'rejected', 'cancelled' => 'background:#FEE2E2;color:#B91C1C;',
        'submitted', 'waiting approval' => 'background:#DBEAFE;color:#1D4ED8;',
        default => 'background:#FEF3C7;color:#B45309;',
    };

    $mrStatus = $formatStatus(data_get($record, 'purchaseRequisition.status'));

    $mrStatusStyle = match (strtolower($mrStatus)) {
        'approved', 'completed' => 'background:#DCFCE7;color:#15803D;',
        'rejected', 'cancelled' => 'background:#FEE2E2;color:#B91C1C;',
        'submitted', 'waiting approval' => 'background:#DBEAFE;color:#1D4ED8;',
        default => 'background:#FEF3C7;color:#B45309;',
    };

    $assignmentInformation = [
        ['Assignment Number', $record->document_no ?: '-'],
        ['Assignment Date', $formatDate($record->document_date)],
        ['Assigned To', data_get($record, 'assignedTo.name') ?: '-'],
        ['Assigned By', data_get($record, 'assignedBy.name') ?: '-'],
        ['Status', $assignmentStatus],
        ['Payment Instruction', $record->payment_instruction ?? '-'],
        ['Remarks', $record->remarks ?: '-'],
    ];

    $materialRequisitionInformation = [
        ['MR Number', $record->pr_number ?: '-'],
        ['MR Date', $formatDate($record->request_date)],
        ['Requester', data_get($record, 'requester.name') ?: '-'],
        ['Department', data_get($record, 'department.department_name') ?: '-'],
        ['Warehouse', data_get($record, 'warehouse.warehouse_name') ?: '-'],
        ['Required Date', $formatDate($record->required_date)],
        ['Priority', $priority],
        ['MR Status', $mrStatus],
    ];
@endphp

<style>
    .amr-general-panels {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 14px;
        padding: 12px;
    }

    .amr-general-panel {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 10px;
        background: #FFFFFF;
        box-shadow: 0 1px 3px rgba(15, 42, 85, 0.06);
    }

    .amr-general-panel-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 38px;
        padding: 8px 14px;
        background: linear-gradient(90deg, #E5EFFD 0%, #DCE8FA 100%);
        border-bottom: 1px solid #D5E2F5;
    }

    .amr-general-panel-title {
        margin: 0;
        color: #17345F;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.3;
    }

    .amr-general-panel-body {
        padding: 8px 14px 10px;
    }

    .amr-general-row {
        display: grid;
        grid-template-columns: minmax(0, 220px) 12px minmax(0, 1fr);
        align-items: start;
        gap: 5px;
        min-height: 21px;
        padding: 2px;
        font-size: 12px;
        line-height: 1.45;
    }

    .amr-general-label {
        color: #263449;
        font-weight: 700;
    }

    .amr-general-colon {
        color: #4B5563;
        text-align: center;
    }

    .amr-general-value {
        min-width: 0;
        color: #263449;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .amr-general-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 5px;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.4;
    }

    @media (max-width: 767px) {
        .amr-general-panels {
            grid-template-columns: minmax(0, 1fr);
        }

        .amr-general-row {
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
                Assignment Material Requisition document information.
            </div>
        </div>
    </div>

    {{-- TWO SIDE-BY-SIDE PANELS --}}
    <div class="amr-general-panels">

        {{-- ASSIGNMENT INFORMATION --}}
        <section class="amr-general-panel">
            <div class="amr-general-panel-header">
                <x-heroicon-o-clipboard-document-list
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="amr-general-panel-title">
                    Assignment Information
                </h3>
            </div>

            <div class="amr-general-panel-body">
                @foreach ($assignmentInformation as [$label, $value])
                    <div class="amr-general-row">
                        <div class="amr-general-label">{{ $label }}</div>
                        <div class="amr-general-colon">:</div>

                        <div class="amr-general-value">
                            @if ($label === 'Status' && $value !== '-')
                                <span class="amr-general-badge"
                                      style="{{ $assignmentStatusStyle }}">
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

        {{-- MATERIAL REQUISITION INFORMATION --}}
        <section class="amr-general-panel">
            <div class="amr-general-panel-header">
                <x-heroicon-o-building-office-2
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="amr-general-panel-title">
                    Material Requisition Information
                </h3>
            </div>

            <div class="amr-general-panel-body">
                @foreach ($materialRequisitionInformation as [$label, $value])
                    <div class="amr-general-row">
                        <div class="amr-general-label">{{ $label }}</div>
                        <div class="amr-general-colon">:</div>

                        <div class="amr-general-value">
                            @if ($label === 'Priority' && $value !== '-')
                                <span class="amr-general-badge"
                                      style="{{ $priorityStyle }}">
                                    {{ $value }}
                                </span>
                            @elseif ($label === 'MR Status' && $value !== '-')
                                <span class="amr-general-badge"
                                      style="{{ $mrStatusStyle }}">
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

    </div>
</div>