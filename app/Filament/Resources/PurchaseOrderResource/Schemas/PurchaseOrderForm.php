<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrderResource\Schemas;

use App\Models\PurchaseOrder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

use Carbon\Carbon;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class PurchaseOrderForm
{
    public static function configure(
        Schema $schema,
    ): Schema {

        return $schema
            ->columns(1)
            ->components([

                /*
                |--------------------------------------------------------------------------
                | GENERAL INFORMATION
                |--------------------------------------------------------------------------
                */

                Section::make('General Information')
                    ->description(
                        'Purchase Order and reference document information.'
                    )
                    ->icon('heroicon-o-information-circle')
                    ->iconColor('primary')
                    ->columnSpanFull()
                    ->extraAttributes([
                        'class' => 'po-general-information',
                    ])
                    ->schema([

                        Grid::make([
                            'default' => 1,
                            'lg' => 2,
                        ])
                            ->schema([

                                /*
                                |--------------------------------------------------------------------------
                                | LEFT PANEL — PURCHASE ORDER INFORMATION
                                |--------------------------------------------------------------------------
                                */

                                Section::make('Purchase Order Information')
                                    ->description(
                                        'General information of this Purchase Order document.'
                                    )
                                    ->icon('heroicon-o-document-text')
                                    ->iconColor('primary')
                                    ->extraAttributes([
                                        'class' => 'po-general-information-panel po-info-section',
                                    ])
                                    ->schema([

                                        Grid::make(1)
                                            ->schema([

                                                /*
                                                |--------------------------------------------------------------------------
                                                | DOCUMENT STATUS
                                                |--------------------------------------------------------------------------
                                                */

                                                Placeholder::make('document_status_display')
                                                    ->label('Document Status')
                                                    ->inlineLabel()
                                                    ->content(
                                                        fn (?PurchaseOrder $record) =>
                                                            $record?->status ?? '-'
                                                    )
                                                    ->extraAttributes([
                                                        'class' => 'po-info-value',
                                                    ]),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | PURCHASING PIC
                                                |--------------------------------------------------------------------------
                                                */

                                                Placeholder::make('purchasing_pic_display')
                                                    ->label('Purchasing PIC')
                                                    ->inlineLabel()
                                                    ->content(
                                                        fn (?PurchaseOrder $record) =>
                                                            $record?->generatedBy?->name ?? '-'
                                                    )
                                                    ->extraAttributes([
                                                        'class' => 'po-info-value',
                                                    ]),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | SUPPLIER
                                                |--------------------------------------------------------------------------
                                                */

                                                Placeholder::make('supplier_display')
                                                    ->label('Supplier')
                                                    ->inlineLabel()
                                                    ->content(
                                                        fn (?PurchaseOrder $record) =>
                                                            $record?->supplier?->supplier_name ?? '-'
                                                    )
                                                    ->extraAttributes([
                                                        'class' => 'po-info-value',
                                                    ]),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | CURRENCY
                                                |--------------------------------------------------------------------------
                                                */

                                                Placeholder::make('currency_display')
                                                    ->label('Currency')
                                                    ->inlineLabel()
                                                    ->content(
                                                        fn (?PurchaseOrder $record) =>
                                                            $record?->currency?->currency_code ?? '-'
                                                    )
                                                    ->extraAttributes([
                                                        'class' => 'po-info-value',
                                                    ]),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | EXCHANGE RATE
                                                |--------------------------------------------------------------------------
                                                */

                                                Placeholder::make('exchange_rate_display')
                                                    ->label('Exchange Rate')
                                                    ->inlineLabel()
                                                    ->content(
                                                        fn (?PurchaseOrder $record) =>
                                                            number_format(
                                                                (float) ($record?->exchange_rate ?? 0),
                                                                4,
                                                                '.',
                                                                ''
                                                            )
                                                    )
                                                    ->extraAttributes([
                                                        'class' => 'po-info-value',
                                                    ]),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | PAYMENT INSTRUCTION
                                                |--------------------------------------------------------------------------
                                                */

                                                Placeholder::make('payment_instruction_display')
                                                    ->label('Payment Instruction')
                                                    ->inlineLabel()
                                                    ->content(
                                                        fn (?PurchaseOrder $record) =>
                                                            $record?->payment_instruction ?? '-'
                                                    )
                                                    ->extraAttributes([
                                                        'class' => 'po-info-value truncate',
                                                    ]),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | EXPECTED DELIVERY DATE
                                                | Preserve existing date calculation behavior.
                                                |--------------------------------------------------------------------------
                                                */

                                                DatePicker::make('expected_delivery_date')
                                                    ->label('Expected Delivery Date')
                                                    ->inlineLabel()
                                                    ->displayFormat('d / m / Y')
                                                    ->native(false)
                                                    ->minDate(
                                                        fn (?PurchaseOrder $record) =>
                                                            $record?->request_date
                                                    )
                                                    ->live()
                                                    ->afterStateUpdated(
                                                        function (
                                                            $state,
                                                            Set $set,
                                                            ?PurchaseOrder $record,
                                                        ): void {
                                                            $requestDate = $record?->request_date;

                                                            if (blank($state) || blank($requestDate)) {
                                                                $set('delivery_time', null);

                                                                return;
                                                            }

                                                            $request = Carbon::parse($requestDate)->startOfDay();
                                                            $expected = Carbon::parse($state)->startOfDay();

                                                            if ($expected->lt($request)) {
                                                                $set('delivery_time', null);

                                                                return;
                                                            }

                                                            $days = $request->diffInDays($expected);

                                                            $set('delivery_time', (string) $days);
                                                        }
                                                    ),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | DELIVERY TIME
                                                | Preserve automatic date synchronization.
                                                |--------------------------------------------------------------------------
                                                */

                                                TextInput::make('delivery_time')
                                                    ->label('Delivery Time (Days)')
                                                    ->inlineLabel()
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->step(1)
                                                    ->rule('integer')
                                                    ->inputMode('numeric')
                                                    ->suffix('DAYS')
                                                    ->live(debounce: 500)
                                                    ->afterStateHydrated(
                                                        function (
                                                            TextInput $component,
                                                            $state,
                                                            ?PurchaseOrder $record,
                                                        ): void {
                                                            // Preserve existing saved value.
                                                            if (filled($state)) {
                                                                return;
                                                            }

                                                            $requestDate = $record?->request_date;
                                                            $expectedDate = $record?->expected_delivery_date;

                                                            if (blank($requestDate) || blank($expectedDate)) {
                                                                return;
                                                            }

                                                            $request = Carbon::parse($requestDate)->startOfDay();
                                                            $expected = Carbon::parse($expectedDate)->startOfDay();

                                                            if ($expected->lt($request)) {
                                                                return;
                                                            }

                                                            $component->state(
                                                                (string) $request->diffInDays($expected)
                                                            );
                                                        }
                                                    )
                                                    ->afterStateUpdated(
                                                        function (
                                                            $state,
                                                            Set $set,
                                                            ?PurchaseOrder $record,
                                                        ): void {
                                                            $requestDate = $record?->request_date;

                                                            if (
                                                                blank($state) ||
                                                                blank($requestDate) ||
                                                                ! is_numeric($state) ||
                                                                (int) $state < 1 ||
                                                                (float) $state !== (float) (int) $state
                                                            ) {
                                                                return;
                                                            }

                                                            $expectedDate = Carbon::parse($requestDate)
                                                                ->startOfDay()
                                                                ->addDays((int) $state);

                                                            $set(
                                                                'expected_delivery_date',
                                                                $expectedDate->toDateString()
                                                            );
                                                        }
                                                    ),

                                                /*
                                                |--------------------------------------------------------------------------
                                                | REMARKS
                                                |--------------------------------------------------------------------------
                                                */

                                                TextInput::make('remarks')
                                                    ->label('Remarks')
                                                    ->inlineLabel()
                                                    ->maxLength(500),

                                            ]),

                                    ]),

                                /*
                                |--------------------------------------------------------------------------
                                | RIGHT PANEL — REFERENCE INFORMATION
                                |--------------------------------------------------------------------------
                                */

                                Section::make('Reference Information')
                                    ->description(
                                        'Reference information copied from Assignment Material Requisition.'
                                    )
                                    ->icon('heroicon-o-link')
                                    ->iconColor('primary')
                                    ->extraAttributes([
                                        'class' => 'po-general-information-panel po-section',
                                    ])
                                    ->columns(1)
                                    ->schema([

                                        /*
                                        |--------------------------------------------------------------------------
                                        | ASSIGNMENT / MATERIAL REQUISITION
                                        |--------------------------------------------------------------------------
                                        */

                                        Placeholder::make('assignment_no')
                                            ->label('Assignment No')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->assignmentMaterialRequisition?->document_no ?? '-'
                                            ),

                                        Placeholder::make('material_requisition_no')
                                            ->label('Material Requisition')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->purchaseRequisition?->pr_no ?? '-'
                                            ),

/*                                        Placeholder::make('company')
                                            ->label('Company')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->company?->company_name ?? '-'
                                            ),*/

                                        Placeholder::make('business_unit')
                                            ->label('Business Unit')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->businessUnit?->business_unit_name ?? '-'
                                            ),

                                        /*
                                        |--------------------------------------------------------------------------
                                        | ORGANIZATION
                                        |--------------------------------------------------------------------------
                                        */

                                        Placeholder::make('branch')
                                            ->label('Branch')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->branch?->branch_name ?? '-'
                                            ),

                                        Placeholder::make('department')
                                            ->label('Department')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->department?->department_name ?? '-'
                                            ),

                                        Placeholder::make('section')
                                            ->label('Section')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->section?->section_name ?? '-'
                                            ),

                                        Placeholder::make('warehouse')
                                            ->label('Warehouse')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->warehouse?->warehouse_name ?? '-'
                                            ),

                                        /*
                                        |--------------------------------------------------------------------------
                                        | REQUEST INFORMATION
                                        |--------------------------------------------------------------------------
                                        */

                                        Placeholder::make('requester')
                                            ->label('Requester')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->requester?->name ?? '-'
                                            ),

                                        Placeholder::make('request_date')
                                            ->label('Request Date')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->request_date?->format('d M Y') ?? '-'
                                            ),

                                        Placeholder::make('required_date')
                                            ->label('Required Date')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->required_date?->format('d M Y') ?? '-'
                                            ),

                                        Placeholder::make('material_type')
                                            ->label('Material Type')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record): string =>
                                                    match (
                                                        $record?->purchaseRequisition?->material_type
                                                    ) {
                                                        'PRODUCT' => 'Product',
                                                        'SERVICES' => 'Services',
                                                        default => '-',
                                                    }
                                            ),

                                        Placeholder::make('allocation_journal')
                                            ->label('Allocation Journal (COA)')
                                                    ->inlineLabel()
                                            ->content(
                                                fn (?PurchaseOrder $record): string =>
                                                    $record
                                                        ?->purchaseRequisition
                                                        ?->allocationJournal
                                                        ?->display_name
                                                        ?? '-'
                                            ),

                                    ]),

                            ]),

                    ]),

                /*
                |--------------------------------------------------------------------------
                | SUPPLIER & SHIPPING INFORMATION
                | UI ONLY — existing relations and data sources preserved
                |--------------------------------------------------------------------------
                */

                Section::make('Supplier & Shipping Information')
                    ->description(
                        'Supplier and shipping destination information for this Purchase Order.'
                    )
                    ->icon('heroicon-o-building-office-2')
                    ->iconColor('primary')
                    ->columnSpanFull()
                    ->extraAttributes([
                        'class' => 'po-general-information po-supplier-shipping',
                    ])
                    ->schema([

                        Grid::make([
                            'default' => 1,
                            'lg' => 2,
                        ])
                            ->schema([

                                /*
                                |--------------------------------------------------------------------------
                                | LEFT PANEL — SUPPLIER INFORMATION
                                |--------------------------------------------------------------------------
                                */

                                Section::make('Supplier Information')
                                    ->description(
                                        'Supplier information for this Purchase Order.'
                                    )
                                    ->icon('heroicon-o-building-office-2')
                                    ->iconColor('primary')
                                    ->extraAttributes([
                                        'class' => 'po-general-information-panel po-supplier-panel',
                                    ])
                                    ->schema([

                                        Placeholder::make('supplier_name')
                                            ->label('Supplier')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->supplier?->supplier_name ?? '-'
                                            ),

                                        Placeholder::make('email')
                                            ->label('Email')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->supplier?->email ?? '-'
                                            ),

                                        Placeholder::make('phone')
                                            ->label('Phone')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->supplier?->phone ?? '-'
                                            ),

                                        Placeholder::make('payment_terms')
                                            ->label('Payment Terms')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->supplier?->paymentTerm?->display_name ?? '-'
                                            ),

                                        Placeholder::make('supplier_address')
                                            ->label('Address')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->supplier?->address ?? '-'
                                            ),

                                    ]),

                                /*
                                |--------------------------------------------------------------------------
                                | RIGHT PANEL — SHIPPING TO
                                |--------------------------------------------------------------------------
                                */

                                Section::make('Shipping To')
                                    ->description(
                                        'Shipping destination information for this Purchase Order.'
                                    )
                                    ->icon('heroicon-o-truck')
                                    ->iconColor('primary')
                                    ->extraAttributes([
                                        'class' => 'po-general-information-panel po-shipping-panel',
                                    ])
                                    ->schema([

                                        Placeholder::make('shipping_name_display')
                                            ->label('Shipping Address')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->shipping_name ?? '-'
                                            ),

                                        Placeholder::make('shipping_address_display')
                                            ->label('Address')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->address ?? '-'
                                            ),

                                        Placeholder::make('shipping_city_display')
                                            ->label('City')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->city ?? '-'
                                            ),

                                        Placeholder::make('shipping_province_display')
                                            ->label('Province')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->province ?? '-'
                                            ),

                                        Placeholder::make('shipping_postal_code_display')
                                            ->label('Postal Code')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->postal_code ?? '-'
                                            ),

                                        Placeholder::make('shipping_country_display')
                                            ->label('Country')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->country ?? '-'
                                            ),

                                        Placeholder::make('shipping_attention_display')
                                            ->label('Attention')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->attention ?? '-'
                                            ),

                                        Placeholder::make('shipping_contact_person_display')
                                            ->label('Contact Person')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->contact_person ?? '-'
                                            ),

                                        Placeholder::make('shipping_phone_display')
                                            ->label('Phone')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->phone ?? '-'
                                            ),

                                        Placeholder::make('shipping_email_display')
                                            ->label('Email')
                                            ->content(
                                                fn (?PurchaseOrder $record) =>
                                                    $record?->shippingAddress?->email ?? '-'
                                            ),

                                    ]),

                            ]),

                    ]),

                    /*
                    |--------------------------------------------------------------------------
                    | SUPPORTING DOCUMENTS
                    |--------------------------------------------------------------------------
                    */

                    Section::make('Supporting Documents')
                        ->description(
                            'Supplier quotations and other supporting documents for this Purchase Order.'
                        )
                        ->icon('heroicon-o-paper-clip')
                        ->iconColor('primary')
                        ->columnSpanFull()
                        ->extraAttributes([
                            'class' => 'po-supporting-documents',
                        ])
                        ->collapsible()
                        ->schema([

                            Placeholder::make('supporting_documents')
                                ->label('Documents')
                                ->content(
                                    fn (?PurchaseOrder $record) =>
                                        self::renderSupportingDocuments($record)
                                ),

                        ]),

            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Supporting Documents — Read Only
    |--------------------------------------------------------------------------
    */

    private static function renderSupportingDocuments(
        ?PurchaseOrder $record
    ): \Illuminate\Support\HtmlString {

        $assignment = $record?->assignmentMaterialRequisition;

        if (! $assignment) {
            return new \Illuminate\Support\HtmlString(
                '
                <div class="po-supporting-documents-table-wrapper">

                    <table class="po-supporting-documents-table">

                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>Type</th>
                                <th>Uploaded By</th>
                                <th>Uploaded At</th>
                                <th>View</th>
                                <th>Download</th>
                            </tr>
                        </thead>

                        <tbody>
                            '.$rows.'
                        </tbody>

                    </table>

                </div>
                '
            );
        }

        $documents = $assignment
            ->documents()
            ->with('uploader')
            ->orderBy('id')
            ->get();

        if ($documents->isEmpty()) {
            return new \Illuminate\Support\HtmlString(
                '<div class="rounded-lg border border-dashed
                    border-gray-300 px-4 py-6 text-center
                    text-sm text-gray-500 dark:border-gray-700">
                    No supporting documents uploaded.
                </div>'
            );
        }

        $rows = '';

        foreach ($documents as $document) {

            $fileName = $document->file_name
                ?: basename($document->file_path);

            $documentType = $document->document_type ?: '-';

            $uploadedBy = $document->uploader?->name ?? '-';

            $uploadedAt = $document->created_at
                ? \App\Support\Timezone\UserTimezone::format(
                    $document->created_at,
                    'd M Y H:i:s'
                )
                : '-';

            $storage = \Illuminate\Support\Facades\Storage::disk(
                'public'
            );

            $exists = $storage->exists($document->file_path);

            $url = $exists
                ? $storage->url($document->file_path)
                : null;

            $viewAction = $url
                ? '<a href="'.e($url).'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1
                            whitespace-nowrap text-primary-600
                            hover:underline">
                        <span>◎</span> Open
                   </a>'
                : '<span class="whitespace-nowrap text-gray-400">
                        Unavailable
                   </span>';

            $downloadAction = $url
                ? '<a href="'.e($url).'"
                        download="'.e($fileName).'"
                        class="inline-flex items-center gap-1
                            whitespace-nowrap text-primary-600
                            hover:underline">
                        <span>↓</span> Download
                   </a>'
                : '<span class="whitespace-nowrap text-gray-400">
                        Unavailable
                   </span>';

            $rows .= '
                <tr class="border-b border-gray-100
                    last:border-0 dark:border-gray-800">

                    <td class="px-3 py-4 text-sm font-semibold
                        text-gray-900 dark:text-white">
                        '.e($fileName).'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4">
                        <span class="inline-flex rounded-md
                            bg-warning-50 px-2 py-1 text-xs
                            font-medium text-warning-700
                            dark:bg-warning-400/10
                            dark:text-warning-400">
                            '.e($documentType).'
                        </span>
                    </td>

                    <td class="whitespace-nowrap px-3 py-4
                        text-sm text-gray-700 dark:text-gray-300">
                        '.e($uploadedBy).'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4
                        text-sm text-gray-700 dark:text-gray-300">
                        '.e($uploadedAt).'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4 text-sm">
                        '.$viewAction.'
                    </td>

                    <td class="whitespace-nowrap px-3 py-4 text-sm">
                        '.$downloadAction.'
                    </td>

                </tr>
            ';
        }

        return new \Illuminate\Support\HtmlString(
            '
            <div class="overflow-x-auto rounded-lg border
                border-gray-200 dark:border-gray-700">

                <table class="w-full text-left">

                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr class="text-xs uppercase
                            tracking-wide text-gray-500">

                            <th class="px-3 py-3">Document</th>
                            <th class="px-3 py-3">Type</th>
                            <th class="px-3 py-3">Uploaded By</th>
                            <th class="px-3 py-3">Uploaded At</th>
                            <th class="px-3 py-3">View</th>
                            <th class="px-3 py-3">Download</th>

                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100
                        dark:divide-gray-800">
                        '.$rows.'
                    </tbody>

                </table>

            </div>
            '
        );
    }

}