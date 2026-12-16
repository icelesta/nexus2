@php
    $shipping = $record->shippingAddress;

    $paymentInformation = [
        ['Payment Instruction', $record->payment_instruction ?: '-'],
        ['Shipping Address', data_get($shipping, 'shipping_name') ?: '-'],
    ];

    $addressLines = $shipping
        ? array_filter([
            $shipping->address,
            $shipping->city,
            trim(implode(' ', array_filter([
                $shipping->province,
                $shipping->postal_code,
            ]))),
            $shipping->country,
        ], fn ($value) => filled($value))
        : [];

    $contactInformation = [
        ['Attention', data_get($shipping, 'attention') ?: '-'],
        ['Contact Person', data_get($shipping, 'contact_person') ?: '-'],
        ['Phone', data_get($shipping, 'phone') ?: '-'],
        ['Email', data_get($shipping, 'email') ?: '-'],
    ];
@endphp

<div style="
    overflow:hidden;
    width:100%;
    border:1px solid #DCE3ED;
    border-radius:12px;
    background:#FFFFFF;
    box-shadow:0 2px 6px rgba(15,42,85,.07);
">

    <style>
        .adm-payment-panels {
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:14px;
            padding:12px;
        }

        .adm-payment-panel {
            min-width:0;
            overflow:hidden;
            border:1px solid #DCE3ED;
            border-radius:10px;
            background:#FFFFFF;
        }

        .adm-payment-panel-header {
            display:flex;
            align-items:center;
            gap:10px;
            min-height:38px;
            padding:8px 14px;
            background:linear-gradient(90deg,#E5EFFD 0%,#DCE8FA 100%);
            border-bottom:1px solid #D5E2F5;
            color:#17345F;
            font-size:13px;
            font-weight:800;
        }

        .adm-payment-panel-body {
            padding:10px 14px;
        }

        .adm-payment-row {
            display:grid;
            grid-template-columns:minmax(0,180px) 12px minmax(0,1fr);
            align-items:start;
            gap:5px;
            min-height:24px;
            padding:3px 2px;
            font-size:12px;
            line-height:1.5;
        }

        .adm-payment-label {
            color:#263449;
            font-weight:700;
        }

        .adm-payment-colon {
            color:#4B5563;
            text-align:center;
        }

        .adm-payment-value {
            min-width:0;
            color:#263449;
            font-weight:500;
            overflow-wrap:anywhere;
        }

        .adm-shipping-details {
            display:grid;
            grid-template-columns:minmax(0,1fr) minmax(0,1fr);
            gap:18px;
            padding:14px;
        }

        .adm-shipping-address {
            min-width:0;
            color:#263449;
            font-size:12px;
            line-height:1.7;
            overflow-wrap:anywhere;
        }

        .adm-shipping-name {
            margin-bottom:4px;
            color:#17345F;
            font-size:13px;
            font-weight:800;
        }

        .adm-shipping-contact-row {
            display:grid;
            grid-template-columns:minmax(0,105px) 12px minmax(0,1fr);
            gap:4px;
            padding:2px 0;
            font-size:12px;
            line-height:1.6;
        }

        @media(max-width:767px) {
            .adm-payment-panels,
            .adm-shipping-details {
                grid-template-columns:minmax(0,1fr);
            }

            .adm-payment-row {
                grid-template-columns:minmax(0,125px) 12px minmax(0,1fr);
            }
        }
    </style>

    {{-- MAIN HEADER --}}
    <div style="
        display:flex;
        align-items:center;
        gap:12px;
        min-height:58px;
        padding:10px 18px;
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
            <x-heroicon-o-truck
                style="width:25px;height:25px;color:#FFFFFF;"
            />
        </div>

        <div>
            <div style="font-size:15px;font-weight:800;color:#FFFFFF;line-height:1.4;">
                Payment &amp; Shipping
            </div>

            <div style="font-size:11px;color:#DBEAFE;line-height:1.4;">
                Assignment payment and delivery information.
            </div>
        </div>
    </div>

    {{-- PAYMENT AND SHIPPING SUMMARY --}}
    <div class="adm-payment-panels">

        <section class="adm-payment-panel">
            <div class="adm-payment-panel-header">
                <x-heroicon-o-credit-card
                    style="width:20px;height:20px;flex-shrink:0;color:#173F7C;"
                />
                Payment Information
            </div>

            <div class="adm-payment-panel-body">
                <div class="adm-payment-row">
                    <div class="adm-payment-label">Payment Instruction</div>
                    <div class="adm-payment-colon">:</div>
                    <div class="adm-payment-value">
                        {{ $paymentInformation[0][1] }}
                    </div>
                </div>
            </div>
        </section>

        <section class="adm-payment-panel">
            <div class="adm-payment-panel-header">
                <x-heroicon-o-map-pin
                    style="width:20px;height:20px;flex-shrink:0;color:#173F7C;"
                />
                Shipping Information
            </div>

            <div class="adm-payment-panel-body">
                <div class="adm-payment-row">
                    <div class="adm-payment-label">Shipping Address</div>
                    <div class="adm-payment-colon">:</div>
                    <div class="adm-payment-value">
                        {{ $paymentInformation[1][1] }}
                    </div>
                </div>
            </div>
        </section>

    </div>

    {{-- SHIPPING ADDRESS INFORMATION --}}
    <div style="padding:0 12px 12px;">

        <section style="
            overflow:hidden;
            border:1px solid #DCE3ED;
            border-radius:10px;
            background:#FFFFFF;
        ">

            <div class="adm-payment-panel-header">
                <x-heroicon-o-truck
                    style="width:21px;height:21px;flex-shrink:0;color:#173F7C;"
                />
                Shipping Address Information
            </div>

            <div class="adm-shipping-details">

                {{-- ADDRESS --}}
                <div class="adm-shipping-address">

                    <div class="adm-shipping-name">
                        {{ data_get($shipping, 'shipping_name') ?: '-' }}
                    </div>

                    @forelse ($addressLines as $line)
                        <div>{{ $line }}</div>
                    @empty
                        <div>-</div>
                    @endforelse

                </div>

                {{-- CONTACT INFORMATION --}}
                <div>
                    @foreach ($contactInformation as [$label, $value])
                        <div class="adm-shipping-contact-row">
                            <div class="adm-payment-label">{{ $label }}</div>
                            <div class="adm-payment-colon">:</div>
                            <div class="adm-payment-value">{{ $value }}</div>
                        </div>
                    @endforeach
                </div>

            </div>
        </section>
    </div>
</div>