<?php

declare(strict_types=1);

namespace App\Filament\Resources\DirectMarkets\Schemas;

use App\Models\DirectMarket;
use App\Models\Item;
use App\Models\Uom;
use App\Models\ItemStock;

use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DirectMarketForm
{
    public static function configure(
        Schema $schema,
    ): Schema {

        return $schema

            ->columns(1)

            ->components([

                /*
                |--------------------------------------------------------------------------
                | DIRECT MARKET INFORMATION
                |--------------------------------------------------------------------------
                */

                Section::make(
                    'Direct Market Information'
                )
                    ->description(
                        'Create a Direct Market request for non-stock / non-warehouse purchasing.'
                    )
                    ->disabled(fn ($livewire): bool =>
                        method_exists($livewire, 'isLevelOneApprovalEdit')
                        && $livewire->isLevelOneApprovalEdit()
                    )
                    ->columnSpanFull()
                    ->schema([

                        Grid::make(12)
                            ->schema([

                                Select::make('material_type')
                                    ->label('Material Type')
                                    ->options([
                                        'PRODUCT' => 'PRODUCT',
                                        'SERVICES' => 'SERVICES',
                                    ])
                                    ->required()
                                    ->live()
                                    ->columnSpan(3),


                                /*
                                |--------------------------------------------------------------------------
                                | REQUEST DATE
                                |--------------------------------------------------------------------------
                                */

                                DatePicker::make(
                                    'request_date'
                                )
                                    ->label(
                                        'Request Date'
                                    )
                                    ->native(false)
                                    ->default(
                                        today()
                                    )
                                    ->minDate(
                                        fn (string $operation) =>
                                            $operation === 'create'
                                                ? today()
                                                : null
                                    )
                                    ->disabled()
                                    ->dehydrated()
                                    ->live()
                                    ->required()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | REQUIRED DATE
                                |--------------------------------------------------------------------------
                                */

                                DatePicker::make(
                                    'required_date'
                                )
                                    ->label(
                                        'Required Date'
                                    )
                                    ->native(false)
                                    ->minDate(
                                        fn ($get) =>
                                            $get(
                                                'request_date'
                                            )
                                    )
                                    ->live()
                                    ->afterStateUpdated(
                                        function (
                                            $state,
                                            $set,
                                            $get
                                        ): void {

                                            $items =
                                                $get('items') ?? [];

                                            foreach (
                                                $items as $key => $item
                                            ) {
                                                $items[$key]['required_date'] =
                                                    $state;
                                            }

                                            $set(
                                                'items',
                                                $items
                                            );
                                        }
                                    )
                                    ->required()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | COMPANY
                                |--------------------------------------------------------------------------
                                */

                                Select::make(
                                    'company_id'
                                )
                                    ->label(
                                        'Company'
                                    )
                                    ->relationship(
                                        'company',
                                        'company_name'
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | BUSINESS UNIT
                                |--------------------------------------------------------------------------
                                */

                                Select::make(
                                    'business_unit_id'
                                )
                                    ->label(
                                        'Business Unit'
                                    )
                                    ->relationship(
                                        'businessUnit',
                                        'business_unit_name'
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | BRANCH
                                |--------------------------------------------------------------------------
                                */

                                Select::make(
                                    'branch_id'
                                )
                                    ->label(
                                        'Branch'
                                    )
                                    ->relationship(
                                        'branch',
                                        'branch_name'
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | DEPARTMENT
                                |--------------------------------------------------------------------------
                                */

                                Select::make(
                                    'department_id'
                                )
                                    ->label(
                                        'Department'
                                    )
                                    ->relationship(
                                        'department',
                                        'department_name'
                                    )
                                    ->default(
                                        fn (): ?int =>
                                            auth()->user()?->department_id
                                    )
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | COST CENTER
                                |--------------------------------------------------------------------------
                                */

                                Select::make(
                                    'cost_center_id'
                                )
                                    ->label(
                                        'Cost Center'
                                    )
                                    ->relationship(
                                        'costCenter',
                                        'cost_center_name'
                                    )
                                    ->searchable()
                                    ->required()
                                    ->preload()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | REQUESTER
                                |--------------------------------------------------------------------------
                                */

                                Select::make(
                                    'requester_id'
                                )
                                    ->label(
                                        'Requester'
                                    )
                                    ->relationship(
                                        'requester',
                                        'name'
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->default(
                                        fn (): ?int =>
                                            auth()->id()
                                    )
                                    ->required()
                                    ->columnSpan(3),

                                Select::make(
                                    'warehouse_id'
                                )
                                    ->label(
                                        'Warehouse'
                                    )
                                    ->relationship(
                                        'warehouse',
                                        'warehouse_name'
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(3),

                                Select::make('allocation_journal_id')
                                    ->label('Allocation Journal (COA)')
                                    ->options(function (callable $get): array {
                                        $materialType = $get('material_type');
                                        $warehouseId = $get('warehouse_id');

                                        $accountType = null;

                                        if ($materialType === 'PRODUCT') {
                                            $accountType = filled($warehouseId)
                                                ? 'Inventory'
                                                : 'Expense';
                                        }

                                        if ($materialType === 'SERVICES' && blank($warehouseId)) {
                                            $accountType = 'Expense';
                                        }

                                        if ($accountType === null) {
                                            return [];
                                        }

                                        return \App\Models\ChartOfAccount::query()
                                            ->where('is_active', true)
                                            ->where('account_type', $accountType)
                                            ->orderBy('account_code')
                                            ->get()
                                            ->mapWithKeys(
                                                fn (\App\Models\ChartOfAccount $coa): array => [
                                                    $coa->id =>
                                                        "{$coa->account_code} - {$coa->account_name}",
                                                ]
                                            )
                                            ->all();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->columnSpan(3),                                    

                                Select::make(
                                    'currency_id'
                                )
                                    ->label(
                                        'Currency'
                                    )
                                    ->relationship(
                                        'currency',
                                        'currency_name',
                                        fn ($query) => $query->active()
                                    )
                                    ->getOptionLabelFromRecordUsing(
                                        fn (\App\Models\Currency $record): string =>
                                            $record->display_name
                                    )
                                    ->searchable([
                                        'currency_code',
                                        'currency_name',
                                    ])
                                    ->preload()
                                    ->required()
                                    ->columnSpan(3),

                                /*
                                |--------------------------------------------------------------------------
                                | REMARKS
                                |--------------------------------------------------------------------------
                                */

                                Textarea::make(
                                    'remarks'
                                )
                                    ->label(
                                        'Remarks'
                                    )
                                    ->rows(3)
                                    ->maxLength(5000)
                                    ->columnSpanFull(),

                            ]),

                    ]),
            /*
            |--------------------------------------------------------------------------
            | DIRECT MARKET ITEMS
            |--------------------------------------------------------------------------
            */

            Section::make(
                'Direct Market Items'
            )
                ->description(
                    'Add the non-stock / non-warehouse items required for this Direct Market.'
                )
                ->columnSpanFull()
                ->schema([

                    Repeater::make(
                        'items'
                    )
                        ->label(
                            'Items'
                        )
                        ->schema([

                            /*
                            |--------------------------------------------------------------------------
                            | EXISTING ITEM ID
                            |--------------------------------------------------------------------------
                            */

                            Hidden::make(
                                'id'
                            ),

                            /*
                            |--------------------------------------------------------------------------
                            | ITEM
                            |--------------------------------------------------------------------------
                            */

                            Hidden::make('item_id')
                                ->required(),

                            TextInput::make('item_display')
                                ->label('Item')
                                ->formatStateUsing(function ($state, $get): string {
                                    $item = Item::query()->find($get('item_id'));

                                    return $item
                                        ? "{$item->item_code} - {$item->item_name}"
                                        : 'Select item using the Items button';
                                })
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpan(3),

                            Actions::make([
                                Action::make('selectItem')
                                    ->label('Items')
                                    ->icon('heroicon-o-queue-list')
                                    ->color('warning')
                                    ->modalHeading('Select Direct Market Item')
                                    ->modalDescription('Select an item from Item Master.')
                                    ->modalWidth('4xl')
                                    ->modalSubmitActionLabel('Select Item')
                                    ->disabled(fn ($livewire): bool =>
                                        method_exists($livewire, 'isLevelOneApprovalEdit')
                                        && $livewire->isLevelOneApprovalEdit()
                                    )
                                    ->fillForm(function ($livewire): array {
                                        return [
                                            'required_date' => $livewire->data['required_date'] ?? null,
                                            'warehouse_id' => $livewire->data['warehouse_id'] ?? null,
                                            'allocation_journal_id' =>
                                                $livewire->data['allocation_journal_id'] ?? null,
                                        ];
                                    })
                                    ->schema([
                                        Select::make('item_id')
                                            ->label('Item')
                                            ->options(
                                                Item::query()
                                                    ->orderBy('item_code')
                                                    ->get()
                                                    ->mapWithKeys(
                                                        fn (Item $item): array => [
                                                            $item->id =>
                                                                "{$item->item_code} - {$item->item_name}",
                                                        ]
                                                    )
                                                    ->all()
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->required()
                                            ->afterStateUpdated(function ($state, $set, $get): void {
                                                if (blank($state)) {
                                                    $set('description', null);
                                                    $set('uom_id', null);
                                                    $set('qty_on_hand', '0');

                                                    return;
                                                }

                                                $item = Item::query()->find($state);

                                                $set('description', $item?->description);
                                                $set('uom_id', $item?->base_uom_id);

                                                $qtyOnHand = ItemStock::query()
                                                    ->where('item_id', $state)
                                                    ->where('warehouse_id', $get('warehouse_id'))
                                                    ->value('qty_on_hand');

                                                $set(
                                                    'qty_on_hand',
                                                    rtrim(
                                                        rtrim(
                                                            number_format((float) ($qtyOnHand ?? 0), 4, '.', ''),
                                                            '0'
                                                        ),
                                                        '.'
                                                    )
                                                );
                                            }),

                                        Select::make('allocation_journal_id')
                                            ->label('Allocation Journal (COA)')
                                            ->options(
                                                \App\Models\ChartOfAccount::query()
                                                    ->where('is_active', true)
                                                    ->orderBy('account_code')
                                                    ->get()
                                                    ->mapWithKeys(
                                                        fn (\App\Models\ChartOfAccount $coa): array => [
                                                            $coa->id =>
                                                                "{$coa->account_code} - {$coa->account_name}",
                                                        ]
                                                    )
                                                    ->all()
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->required(),

                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('qty')
                                                    ->label('Quantity')
                                                    ->numeric()
                                                    ->minValue(0.0001)
                                                    ->step(0.0001)
                                                    ->required(),

                                                TextInput::make('qty_on_hand')
                                                    ->label('Qty On Hand')
                                                    ->disabled()
                                                    ->dehydrated(false),

                                                Select::make('uom_id')
                                                    ->label('Unit of Measure')
                                                    ->options(function ($get): array {
                                                        $item = Item::query()->find($get('item_id'));

                                                        if (! $item?->base_uom_id) {
                                                            return [];
                                                        }

                                                        return Uom::query()
                                                            ->where('id', $item->base_uom_id)
                                                            ->pluck('uom_name', 'id')
                                                            ->all();
                                                    })
                                                    ->disabled()
                                                    ->dehydrated()
                                                    ->required(),

                                                DatePicker::make('required_date')
                                                    ->label('Required Date')
                                                    ->native(false)
                                                    ->disabled()
                                                    ->dehydrated()
                                                    ->required(),
                                            ]),

                                        Select::make('warehouse_id')
                                            ->label('Warehouse')
                                            ->options(
                                                \App\Models\Warehouse::query()
                                                    ->orderBy('warehouse_name')
                                                    ->pluck('warehouse_name', 'id')
                                                    ->all()
                                            )
                                            ->disabled()
                                            ->dehydrated(),
                                    ])
                                    ->action(function (
                                        array $data,
                                        $livewire,
                                        $schemaSet,
                                    ): void {
                                        $itemId = (int) ($data['item_id'] ?? 0);

                                        $item = Item::query()->findOrFail($itemId);

                                        $schemaSet('item_id', $item->id);
                                        $schemaSet(
                                            'item_display',
                                            "{$item->item_code} - {$item->item_name}"
                                        );
                                        $schemaSet('uom_id', $item->base_uom_id);
                                        $schemaSet('qty', $data['qty']);

                                        $schemaSet(
                                            'required_date',
                                            $livewire->data['required_date'] ?? null
                                        );

                                        $schemaSet(
                                            'allocation_journal_id',
                                            $data['allocation_journal_id']
                                        );
                                    }),
                            ])
                                ->verticallyAlignEnd()
                                ->alignment(\Filament\Support\Enums\Alignment::Center)
                                ->columnSpan(1),


                            /*
                            |--------------------------------------------------------------------------
                            | UOM
                            |--------------------------------------------------------------------------
                            */

                            Select::make(
                                'uom_id'
                            )
                                ->label(
                                    'UOM'
                                )
                                ->options(
                                    function (
                                        $get
                                    ): array {

                                        $itemId =
                                            $get('item_id');

                                        if (
                                            blank($itemId)
                                        ) {
                                            return [];
                                        }

                                        $item =
                                            Item::query()
                                                ->find($itemId);

                                        $uomId =
                                            $item?->base_uom_id;

                                        if (
                                            blank($uomId)
                                        ) {
                                            return [];
                                        }

                                        return Uom::query()
                                            ->where(
                                                'id',
                                                $uomId
                                            )
                                            ->pluck(
                                                'uom_name',
                                                'id'
                                            )
                                            ->all();
                                    }
                                )
                                ->disabled()
                                ->dehydrated()
                                ->required()
                                ->columnSpan(2),

                            /*
                            |--------------------------------------------------------------------------
                            | QTY
                            |--------------------------------------------------------------------------
                            */

                            TextInput::make(
                                'qty'
                            )
                                ->label(
                                    'Qty'
                                )
                                ->numeric()
                                ->minValue(
                                    0.0001
                                )
                                ->step(
                                    0.01
                                )
                                ->required()
                                ->columnSpan(1),

                            /*
                            |--------------------------------------------------------------------------
                            | REQUIRED DATE
                            |--------------------------------------------------------------------------
                            */

                            DatePicker::make(
                                'required_date'
                            )
                                ->label(
                                    'Required Date'
                                )
                                ->native(false)
                                ->default(
                                    fn ($get) =>
                                        $get(
                                            '../../required_date'
                                        )
                                )
                                ->disabled()
                                ->dehydrated()
                                ->required()
                                ->disabled(fn ($livewire): bool =>
                                    method_exists($livewire, 'isLevelOneApprovalEdit')
                                    && $livewire->isLevelOneApprovalEdit()
                                )

                                ->columnSpan(3),
                            Select::make('allocation_journal_id')
                                ->label('Journal (COA)')
                                ->options(
                                    \App\Models\ChartOfAccount::query()
                                        ->where('is_active', true)
                                        ->orderBy('account_code')
                                        ->get()
                                        ->mapWithKeys(
                                            fn (\App\Models\ChartOfAccount $coa): array => [
                                                $coa->id =>
                                                    "{$coa->account_code} - {$coa->account_name}",
                                            ]
                                        )
                                        ->all()
                                )
                                ->default(
                                    fn (callable $get): ?int =>
                                        $get('../../allocation_journal_id')
                                            ? (int) $get('../../allocation_journal_id')
                                            : null
                                )
                                ->searchable()
                                ->preload()
                                ->required()
                                ->columnSpan(3),


                            /*
                            |--------------------------------------------------------------------------
                            | ITEM REMARKS
                            |--------------------------------------------------------------------------
                            */

                            Textarea::make(
                                'remarks'
                            )
                                ->label(
                                    'Item Remarks'
                                )
                                ->rows(1)
                                ->autosize()
                                ->maxLength(5000)
                                ->disabled(fn ($livewire): bool =>
                                    method_exists($livewire, 'isLevelOneApprovalEdit')
                                    && $livewire->isLevelOneApprovalEdit()
                                )
                                ->columnSpan(3),

                        ])
                        ->columns(16)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add Direct Market Item')
                        ->addable(fn ($livewire): bool =>
                            ! (
                                method_exists($livewire, 'isLevelOneApprovalEdit')
                                && $livewire->isLevelOneApprovalEdit()
                            )
                        )
                        ->deletable(fn ($livewire): bool =>
                            ! (
                                method_exists($livewire, 'isLevelOneApprovalEdit')
                                && $livewire->isLevelOneApprovalEdit()
                            )
                        )
                        ->reorderable(false)
                        ->collapsible()

                    ]),

            ]);
    }
}