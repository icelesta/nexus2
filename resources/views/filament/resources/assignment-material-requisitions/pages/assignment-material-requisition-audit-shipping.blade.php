@php
    $formatAuditDate = fn ($value) => filled($value)
        ? \App\Support\Timezone\UserTimezone::format($value, 'd M Y H:i:s')
        : '-';

    $auditInformation = [
        ['Created By', data_get($record, 'createdBy.name') ?: '-'],
        ['Created At', $formatAuditDate($record->created_at)],
        ['Updated By', data_get($record, 'updatedBy.name') ?: '-'],
        ['Updated At', $formatAuditDate($record->updated_at)],
    ];

    $shippingInformation = [
        ['Shipping Address', data_get($record, 'shippingAddress.shipping_name') ?: '-'],
        ['Address', data_get($record, 'shippingAddress.address') ?: '-'],
        ['City', data_get($record, 'shippingAddress.city') ?: '-'],
        ['Province', data_get($record, 'shippingAddress.province') ?: '-'],
        ['Postal Code', data_get($record, 'shippingAddress.postal_code') ?: '-'],
        ['Country', data_get($record, 'shippingAddress.country') ?: '-'],
        ['Attention', data_get($record, 'shippingAddress.attention') ?: '-'],
        ['Contact Person', data_get($record, 'shippingAddress.contact_person') ?: '-'],
        ['Phone', data_get($record, 'shippingAddress.phone') ?: '-'],
        ['Email', data_get($record, 'shippingAddress.email') ?: '-'],
    ];
@endphp

<style>
    .amr-audit-shipping-wrapper {
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    .amr-audit-shipping-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 18px;
        min-height: 58px;
        background: linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    .amr-audit-shipping-header-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border: 1px solid rgba(255,255,255,.25);
        border-radius: 9px;
        background: rgba(255,255,255,.10);
    }

    .amr-audit-shipping-title {
        color: #FFFFFF;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.4;
    }

    .amr-audit-shipping-description {
        color: #DBEAFE;
        font-size: 11px;
        line-height: 1.4;
    }

    .amr-audit-shipping-panels {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 14px;
        padding: 12px;
    }

    .amr-audit-panel {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 10px;
        background: #FFFFFF;
        box-shadow: 0 1px 3px rgba(15,42,85,.06);
    }

    .amr-audit-panel-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 38px;
        padding: 8px 14px;
        background: linear-gradient(90deg,#E5EFFD 0%,#DCE8FA 100%);
        border-bottom: 1px solid #D5E2F5;
    }

    .amr-audit-panel-title {
        margin: 0;
        color: #17345F;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.3;
    }

    .amr-audit-panel-body {
        padding: 8px 14px 10px;
    }

    .amr-audit-row {
        display: grid;
        grid-template-columns: minmax(0, 180px) 12px minmax(0, 1fr);
        align-items: start;
        gap: 5px;
        min-height: 21px;
        padding: 2px;
        font-size: 12px;
        line-height: 1.45;
    }

    .amr-audit-label {
        color: #263449;
        font-weight: 700;
    }

    .amr-audit-colon {
        color: #4B5563;
        text-align: center;
    }

    .amr-audit-value {
        min-width: 0;
        color: #263449;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    @media (max-width: 767px) {
        .amr-audit-shipping-panels {
            grid-template-columns: minmax(0, 1fr);
        }

        .amr-audit-row {
            grid-template-columns: minmax(0, 125px) 12px minmax(0, 1fr);
        }
    }
</style>

<div class="amr-audit-shipping-wrapper">

    {{-- MAIN HEADER --}}
    <div class="amr-audit-shipping-header">
        <div class="amr-audit-shipping-header-icon">
            <x-heroicon-o-information-circle
                style="width:25px;height:25px;color:#FFFFFF;"
            />
        </div>

        <div>
            <div class="amr-audit-shipping-title">
                Audit & Shipping Information
            </div>

            <div class="amr-audit-shipping-description">
                Document audit trail and shipping destination information.
            </div>
        </div>
    </div>

    <div class="amr-audit-shipping-panels">

        {{-- AUDIT INFORMATION --}}
        <section class="amr-audit-panel">
            <div class="amr-audit-panel-header">
                <x-heroicon-o-clipboard-document-check
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="amr-audit-panel-title">
                    Audit Information
                </h3>
            </div>

            <div class="amr-audit-panel-body">
                @foreach ($auditInformation as [$label, $value])
                    <div class="amr-audit-row">
                        <div class="amr-audit-label">{{ $label }}</div>
                        <div class="amr-audit-colon">:</div>
                        <div class="amr-audit-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- SHIPPING ADDRESS INFORMATION --}}
        <section class="amr-audit-panel">
            <div class="amr-audit-panel-header">
                <x-heroicon-o-truck
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />

                <h3 class="amr-audit-panel-title">
                    Shipping Address Information
                </h3>
            </div>

            <div class="amr-audit-panel-body">
                @foreach ($shippingInformation as [$label, $value])
                    <div class="amr-audit-row">
                        <div class="amr-audit-label">{{ $label }}</div>
                        <div class="amr-audit-colon">:</div>
                        <div class="amr-audit-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </section>

    </div>
</div>