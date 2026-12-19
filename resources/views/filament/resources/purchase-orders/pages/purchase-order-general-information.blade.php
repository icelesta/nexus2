@php
    $formatDate = fn ($value) => filled($value)
        ? \Illuminate\Support\Carbon::parse($value)->format('d M Y')
        : '-';

    $purchaseOrderInformation = [
        ['Document Status', $record->status ?? '-'],
        ['Purchasing PIC', data_get($record, 'generatedBy.name') ?: '-'],
        ['Supplier', data_get($record, 'supplier.supplier_name') ?: '-'],
        ['Currency', data_get($record, 'currency.currency_code') ?: '-'],
        ['Exchange Rate', number_format((float) ($record->exchange_rate ?? 0), 4, '.', '')],
        ['Payment Instruction', $record->payment_instruction ?: '-'],
    ];

    $referenceInformation = [
        ['Assignment No', data_get($record, 'assignmentMaterialRequisition.document_no') ?: '-'],
        ['Material Requisition', data_get($record, 'purchaseRequisition.pr_no') ?: '-'],
        ['Company', data_get($record, 'company.company_name') ?: '-'],
        ['Business Unit', data_get($record, 'businessUnit.business_unit_name') ?: '-'],
        ['Branch', data_get($record, 'branch.branch_name') ?: '-'],
        ['Department', data_get($record, 'department.department_name') ?: '-'],
        ['Section', data_get($record, 'section.section_name') ?: '-'],
        ['Warehouse', data_get($record, 'warehouse.warehouse_name') ?: '-'],
        ['Requester', data_get($record, 'requester.name') ?: '-'],
        ['Request Date', $formatDate($record->request_date)],
        ['Required Date', $formatDate($record->required_date)],
        ['Material Type', match (data_get($record, 'purchaseRequisition.material_type')) {
            'PRODUCT' => 'Product',
            'SERVICES' => 'Services',
            default => '-',
        }],
        ['Allocation Journal (COA)', data_get($record, 'purchaseRequisition.allocationJournal.display_name') ?: '-'],
    ];
@endphp

<style>
    .po-amr-general {
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    .po-amr-general-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 58px;
        padding: 10px 18px;
        background: linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    .po-amr-general-panels {
        display: grid;
        grid-template-columns: minmax(0,1fr) minmax(0,1fr);
        gap: 14px;
        padding: 12px;
    }

    .po-amr-general-panel {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 10px;
        background: #FFFFFF;
        box-shadow: 0 1px 3px rgba(15,42,85,.06);
    }

    .po-amr-general-panel-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 38px;
        padding: 8px 14px;
        background: linear-gradient(90deg,#E5EFFD 0%,#DCE8FA 100%);
        border-bottom: 1px solid #D5E2F5;
    }

    .po-amr-general-panel-title {
        margin: 0;
        color: #17345F;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.3;
    }

    .po-amr-general-panel-body {
        padding: 8px 14px 10px;
    }

    .po-amr-general-row {
        display: grid;
        grid-template-columns: minmax(0,220px) 12px minmax(0,1fr);
        align-items: start;
        gap: 5px;
        min-height: 21px;
        padding: 2px;
        font-size: 12px;
        line-height: 1.45;
    }

    .po-amr-general-label {
        color: #263449;
        font-weight: 700;
    }

    .po-amr-general-colon {
        color: #4B5563;
        text-align: center;
    }

    .po-amr-general-value {
        min-width: 0;
        color: #263449;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    @media(max-width:767px) {
        .po-amr-general-panels {
            grid-template-columns: minmax(0,1fr);
        }

        .po-amr-general-row {
            grid-template-columns: minmax(0,125px) 12px minmax(0,1fr);
        }
    }
</style>

<div class="po-amr-general">
    <div class="po-amr-general-header">
        <div style="display:flex;align-items:center;justify-content:center;width:38px;height:38px;flex-shrink:0;border:1px solid rgba(255,255,255,.25);border-radius:9px;background:rgba(255,255,255,.10);">
            <x-heroicon-o-information-circle style="width:25px;height:25px;color:#FFFFFF;" />
        </div>
        <div>
            <div style="font-size:15px;font-weight:800;color:#FFFFFF;line-height:1.4;">
                General Information
            </div>
            <div style="font-size:11px;color:#DBEAFE;line-height:1.4;">
                Purchase Order and reference document information.
            </div>
        </div>
    </div>

    <div class="po-amr-general-panels">
        <section class="po-amr-general-panel">
            <div class="po-amr-general-panel-header">
                <x-heroicon-o-document-text style="width:21px;height:21px;flex-shrink:0;color:#173F7C;" />
                <h3 class="po-amr-general-panel-title">Purchase Order Information</h3>
            </div>
            <div class="po-amr-general-panel-body">
                @foreach ($purchaseOrderInformation as [$label, $value])
                    <div class="po-amr-general-row">
                        <div class="po-amr-general-label">{{ $label }}</div>
                        <div class="po-amr-general-colon">:</div>
                        <div class="po-amr-general-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="po-amr-general-panel">
            <div class="po-amr-general-panel-header">
                <x-heroicon-o-link style="width:21px;height:21px;flex-shrink:0;color:#173F7C;" />
                <h3 class="po-amr-general-panel-title">Reference Information</h3>
            </div>
            <div class="po-amr-general-panel-body">
                @foreach ($referenceInformation as [$label, $value])
                    <div class="po-amr-general-row">
                        <div class="po-amr-general-label">{{ $label }}</div>
                        <div class="po-amr-general-colon">:</div>
                        <div class="po-amr-general-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>