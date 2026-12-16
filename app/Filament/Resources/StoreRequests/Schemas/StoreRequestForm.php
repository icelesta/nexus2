<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Schemas;

use App\Models\Item;
use App\Models\StoreRequest;
use App\Models\ItemStock;
use App\Models\Uom;
use App\Models\Warehouse;
use App\Models\ChartOfAccount;

use Illuminate\Validation\Rule;
use App\Services\Inventory\StoreRequestItemService;
use App\Services\Inventory\StoreRequestItemLookupService;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StoreRequestForm
{
    public static function configure(
        Schema $schema,
    ): Schema {
        return $schema
            ->columns(1)
            ->components([

                /*
                |--------------------------------------------------------------------------
                | STORE REQUEST INFORMATION
                |--------------------------------------------------------------------------
                */

                Section::make('Store Request Information')
                    ->description(
                        'Automatically generated document information.'
                    )
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(12)
                            ->schema([

                                TextInput::make('sr_no')
                                    ->label('SR Number')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->placeholder('Generated automatically')
                                    ->columnSpan(3),

                                DatePicker::make('sr_date')
                                    ->label('SR Date')
                                    ->default(today())
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->columnSpan(3),

                                Select::make('company_id')
                                    ->label('Company')
                                    ->relationship(
                                        'company',
                                        'company_name'
                                    )
                                    ->default(
                                        fn (): ?int =>
                                            auth()->user()?->company_id
                                    )
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->columnSpan(3),

                                Select::make('department_id')
                                    ->label('Department')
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
                                    ->required()
                                    ->columnSpan(3),

                                Select::make('requester_id')
                                    ->label('Requester')
                                    ->relationship(
                                        'requester',
                                        'name'
                                    )
                                    ->default(
                                        fn (): ?int => auth()->id()
                                    )
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->columnSpan(4),

                            ]),
                    ]),

                /*
                |--------------------------------------------------------------------------
                | REQUEST DETAILS
                |--------------------------------------------------------------------------
                */

                Section::make('Request Details')
                    ->description(
                        'Select the warehouse, allocation journal, required date, and request priority.'
                    )
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(12)
                            ->schema([

                                Select::make('warehouse_id')
                                    ->label('Warehouse')
                                    ->options(
                                        fn (): array =>
                                            Warehouse::query()
                                                ->where(
                                                    'company_id',
                                                    auth()->user()?->company_id
                                                )
                                                ->where('is_active', true)
                                                ->orderBy('warehouse_name')
                                                ->pluck(
                                                    'warehouse_name',
                                                    'id'
                                                )
                                                ->all()
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(
                                        function (
                                            $state,
                                            $set,
                                            $get
                                        ): void {
                                            $items = $get('items') ?? [];

                                            foreach ($items as $key => $item) {
                                                $itemId = $item['item_id'] ?? null;

                                                $items[$key]['available_stock'] =
                                                    filled($state) && filled($itemId)
                                                        ? app(StoreRequestItemService::class)
                                                            ->getAvailableStock(
                                                                (int) $itemId,
                                                                (int) $state,
                                                            )
                                                        : null;
                                            }

                                            $set('items', $items);
                                        }
                                    )
                                    ->required()
                                    ->columnSpan(3),

                                Select::make('allocation_journal_coa_id')
                                    ->label('Allocation Journal (COA)')
                                    ->options(
                                        fn ($get): array => ChartOfAccount::query()
                                            ->where(
                                                'company_id',
                                                $get('company_id') ?? auth()->user()?->company_id
                                            )
                                            ->where('account_type', 'Expense')
                                            ->where('is_active', true)
                                            ->orderBy('account_code')
                                            ->get()
                                            ->mapWithKeys(
                                                fn (ChartOfAccount $account): array => [
                                                    $account->id => "{$account->account_code} - {$account->account_name}",
                                                ]
                                            )
                                            ->all()
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->nullable()
                                    ->afterStateUpdated(
                                        function ($state, $set, $get): void {
                                            $items = $get('items') ?? [];

                                            foreach ($items as $key => $item) {
                                                if ((bool) ($item['allocation_journal_is_default'] ?? true)) {
                                                    $items[$key]['allocation_journal_coa_id'] = $state;
                                                    $items[$key]['allocation_journal_is_default'] = true;
                                                }
                                            }

                                            $set('items', $items);
                                        }
                                    )
                                    ->rules([
                                        Rule::exists('chart_of_accounts', 'id')
                                            ->where('company_id', auth()->user()?->company_id)
                                            ->where('account_type', 'Expense')
                                            ->where('is_active', true)
                                            ->whereNull('deleted_at'),
                                    ])
                                    ->columnSpan(3),

                                DatePicker::make('required_date')
                                    ->label('Required Date')
                                    ->native(false)
                                    ->minDate(today())
                                    ->required()
                                    ->columnSpan(3),

                                Select::make('priority')
                                    ->label('Priority')
                                    ->options([
                                        'NORMAL' => 'Normal',
                                        'URGENT' => 'Urgent',
                                    ])
                                    ->default('NORMAL')
                                    ->required()
                                    ->columnSpan(3),

                                Textarea::make('purpose')
                                    ->label('Purpose / Remarks')
                                    ->rows(3)
                                    ->maxLength(5000)
                                    ->columnSpanFull(),

                            ]),
                    ]),

                /*
                |--------------------------------------------------------------------------
                | STORE REQUEST ITEMS
                |--------------------------------------------------------------------------
                */

                Section::make('Store Request Items')
                    ->description(
                        'Select active inventory items. Available stock is displayed according to the selected warehouse.'
                    )
                    ->icon('heroicon-o-archive-box')
                    ->extraAttributes([
                        'class' => 'nexus-sr-items-section',
                    ])
                    ->columnSpanFull()
                    ->schema([

                    Repeater::make('items')
                        ->label('Request Items')
                        ->itemLabel(function (array $state): ?string {
                            $itemId = $state['item_id'] ?? null;

                            if (blank($itemId)) {
                                return 'New Request Item';
                            }

                            $item = Item::query()->find($itemId);

                            return $item
                                ? "{$item->item_code} - {$item->item_name}"
                                : 'Request Item';
                        })
                        ->extraAttributes([
                            'class' => 'nexus-sr-items-repeater',
                        ])
                        ->schema([

                            Hidden::make('id'),

                            Hidden::make('allocation_journal_is_default')
                                ->default(true),

                            Hidden::make('item_id')
                                ->required(),

                            Hidden::make('average_price_movement_id'),

                            Hidden::make('average_price_reselected')
                                ->default(false),

                            Section::make('01. Item Information | Select inventory item and specify the requested quantity.')
                                ->description('')
                                ->icon('heroicon-o-cube')
                                ->extraAttributes([
                                    'class' => 'nexus-sr-item-info',
                                ])
                                ->columns(12)
                                ->compact()
                                ->schema([

                            TextInput::make('item_display')
                                ->label('Item')
                                ->formatStateUsing(function ($state, $get): string {
                                    $item = Item::query()->find($get('item_id'));

                                    return $item
                                        ? "{$item->item_code} - {$item->item_name}"
                                        : 'Select item using the button';
                                })
                                ->disabled()
                                ->dehydrated(false)
                                ->columnSpan(7),

                    Actions::make([
                        Action::make('selectItem')
                            ->label('')
                            ->icon('heroicon-o-queue-list')
                            ->color('primary')
                            ->modalHeading('')
                            ->modalWidth('7xl')
                            ->modalSubmitActionLabel('Select Item')
                            ->schema([
                                Hidden::make('search')
                                    ->default(''),

                                Hidden::make('selected_item_id')
                                    ->required(),

                                Hidden::make('per_page')
                                    ->default('10'),

                                Hidden::make('page')
                                    ->default(1),
                            ])

                            ->modalContent(
                                function (
                                    Action $action,
                                    $livewire,
                                ) {
                                    $actionData = $action->getRawData();

                                    $warehouseId = (int) (
                                        $livewire->data['warehouse_id'] ?? 0
                                    );

                                    return view(
                                        'filament.store-requests.item-selection-modal',
                                        [
                                            'action' => $action,
                                            'warehouseSelected' => $warehouseId > 0,
                                            'items' => $warehouseId > 0
                                                ? app(StoreRequestItemLookupService::class)
                                                    ->getItemsForWarehouse(
                                                        $warehouseId,
                                                        $actionData['search'] ?? null,
                                                        $actionData['per_page'] ?? 10,
                                                        (int) ($actionData['page'] ?? 1),
                                                    )
                                                : collect(),
                                        ]
                                    );
                                }
                            )

                            ->action(
                                function (
                                    array $data,
                                    $livewire,
                                    $schemaSet,
                                    $schemaGet,
                                ): void {
                                    $warehouseId = (int) (
                                        $livewire->data['warehouse_id'] ?? 0
                                    );

                                    $itemId = (int) (
                                        $data['selected_item_id'] ?? 0
                                    );

                                    if (! $warehouseId || ! $itemId) {
                                        throw \Illuminate\Validation\ValidationException::withMessages([
                                            'selected_item_id' => 'Please select a Warehouse and an Inventory Item.',
                                        ]);
                                    }

                                    $item = Item::query()
                                        ->inventory()
                                        ->where('is_active', true)
                                        ->findOrFail($itemId);

                                    $stockExists = ItemStock::query()
                                        ->where('warehouse_id', $warehouseId)
                                        ->where('item_id', $itemId)
                                        ->exists();

                                    if (! $stockExists) {
                                        throw \Illuminate\Validation\ValidationException::withMessages([
                                            'selected_item_id' => 'This item is not registered in the selected Warehouse.',
                                        ]);
                                    }

                                    if (! $item->base_uom_id) {
                                        throw \Illuminate\Validation\ValidationException::withMessages([
                                            'selected_item_id' => 'This item does not have a Base UOM.',
                                        ]);
                                    }

                                    $availableStock = app(StoreRequestItemService::class)
                                        ->getAvailableStock(
                                            $itemId,
                                            $warehouseId,
                                        );

                                    $averagePriceMovement = app(StoreRequestItemLookupService::class)
                                        ->getLatestAveragePriceMovement(
                                            $itemId,
                                            $warehouseId,
                                        );

                                    if ($averagePriceMovement === null) {
                                        throw \Illuminate\Validation\ValidationException::withMessages([
                                            'selected_item_id' => 'Average Price belum tersedia untuk item pada Warehouse yang dipilih. Item tidak dapat dipilih.',
                                        ]);
                                    }

                                    $schemaSet('item_id', $itemId);

                                    $schemaSet(
                                        'average_price_movement_id',
                                        (int) $averagePriceMovement->id,
                                    );

                                    $schemaSet('average_price_reselected', true);

                                    $averagePrice = (string) $averagePriceMovement->avg_cost_after;

                                    $schemaSet('average_price_snapshot', $averagePrice);

                                    $schemaSet(
                                        'average_price_display',
                                        number_format((float) $averagePrice, 2, ',', '.'),
                                    );

                                    $requestQty = $schemaGet('request_qty');

                                    $totalAmount = filled($requestQty)
                                        ? app(StoreRequestItemService::class)->calculateTotalAmount(
                                            (string) $requestQty,
                                            $averagePrice,
                                        )
                                        : null;

                                    $schemaSet('total_amount', $totalAmount);

                                    $schemaSet(
                                        'total_amount_display',
                                        $totalAmount !== null
                                            ? number_format((float) $totalAmount, 2, ',', '.')
                                            : null,
                                    );

                                    $schemaSet(
                                        'item_display',
                                        "{$item->item_code} - {$item->item_name}"
                                    );

                                    $schemaSet('uom_id', (int) $item->base_uom_id);

                                    $schemaSet('available_stock', $availableStock);

                                    $schemaSet(
                                        'allocation_journal_coa_id',
                                        $livewire->data['allocation_journal_coa_id'] ?? null,
                                    );

                                    $schemaSet('allocation_journal_is_default', true);
                                }
                            ),
                            ])
                                ->verticallyAlignEnd()
                                ->columnSpan(1),

                            Select::make('uom_id')
                                ->label('UOM')
                                ->options(function ($get): array {
                                    $itemId = $get('item_id');

                                    if (blank($itemId)) {
                                        return [];
                                    }

                                    $item = Item::query()->find($itemId);

                                    if (! $item?->base_uom_id) {
                                        return [];
                                    }

                                    return Uom::query()
                                        ->whereKey($item->base_uom_id)
                                        ->pluck('uom_name', 'id')
                                        ->all();
                                })
                                ->disabled()
                                ->dehydrated()
                                ->required()
                                ->columnSpan(2),

                            TextInput::make('available_stock')
                                ->label('Available Stock')
                                ->numeric()
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Select item and warehouse')
                                ->columnSpan(2),
                                ])
                                ->columnSpanFull(),

                            Hidden::make('average_price_snapshot'),

                            Hidden::make('total_amount'),

                            Section::make('02. Price Information | Price snapshot and calculated request amount.')
                                ->description('')
                                ->icon('heroicon-o-tag')
                                ->extraAttributes([
                                    'class' => 'nexus-sr-price-info',
                                ])
                                ->columns(12)
                                ->compact()
                                ->schema([

                            Hidden::make('average_price_snapshot'),

                            Hidden::make('total_amount'),

                            TextInput::make('average_price_display')
                                ->label('Item Price (IDR)')
                                ->disabled()
                                ->dehydrated(false)
                                ->extraInputAttributes([
                                    'class' => 'font-semibold text-gray-950 dark:text-white text-sm',
                                ])
                                ->placeholder('Select item')
                                ->columnSpan(4),

                            TextInput::make('total_amount_display')
                                ->label('Total Amount (IDR)')
                                ->disabled()
                                ->dehydrated(false)
                                ->extraInputAttributes([
                                    'class' => 'font-bold text-gray-950 dark:text-white text-sm',
                                ])
                                ->placeholder('Calculated automatically')
                                ->columnSpan(4),

                            TextInput::make('request_qty')
                                ->label('Request Qty')
                                ->numeric()
                                ->minValue(0.0001)
                                ->maxValue(
                                    fn ($get): ?float =>
                                        filled($get('available_stock'))
                                            ? (float) $get('available_stock')
                                            : null
                                )
                                ->step(0.0001)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, $set, $get): void {
                                    $averagePrice = $get('average_price_snapshot');

                                    if (blank($state) || blank($averagePrice)) {
                                        $set('total_amount', null);
                                        $set('total_amount_display', null);

                                        return;
                                    }

                                    $totalAmount = app(StoreRequestItemService::class)
                                        ->calculateTotalAmount(
                                            (string) $state,
                                            (string) $averagePrice,
                                        );

                                    $set('total_amount', $totalAmount);

                                    $set(
                                        'total_amount_display',
                                        number_format((float) $totalAmount, 2, ',', '.'),
                                    );
                                })
                                ->required()
                                ->columnSpan(4),
                                ])
                                ->columnSpanFull(),

                            Section::make('03. Accounting Information | Allocation account and item-specific remarks.')
                                ->description('')
                                ->icon('heroicon-o-banknotes')
                                ->extraAttributes([
                                    'class' => 'nexus-sr-accounting-info',
                                ])
                                ->columns(12)
                                ->compact()
                                ->schema([

                            Select::make('allocation_journal_coa_id')
                                ->label('Allocation Journal')
                                ->options(
                                    fn ($get): array => ChartOfAccount::query()
                                        ->where(
                                            'company_id',
                                            $get('../../company_id') ?? auth()->user()?->company_id
                                        )
                                        ->where('account_type', 'Expense')
                                        ->where('is_active', true)
                                        ->orderBy('account_code')
                                        ->get()
                                        ->mapWithKeys(
                                            fn (ChartOfAccount $account): array => [
                                                $account->id => "{$account->account_code} - {$account->account_name}",
                                            ]
                                        )
                                        ->all()
                                )
                                ->searchable()
                                ->preload()
                                ->nullable()
                                ->live()
                                ->afterStateUpdated(
                                    function ($state, $set, $get): void {
                                        $selectedCoaId = filled($state)
                                            ? (int) $state
                                            : null;

                                        $headerCoaId = $get('../../allocation_journal_coa_id');

                                        $headerCoaId = filled($headerCoaId)
                                            ? (int) $headerCoaId
                                            : null;

                                        $set(
                                            'allocation_journal_is_default',
                                            $selectedCoaId === $headerCoaId,
                                        );
                                    }
                                )
                                ->rules([
                                    Rule::exists('chart_of_accounts', 'id')
                                        ->where(
                                            'company_id',
                                            auth()->user()?->company_id
                                        )
                                        ->where('account_type', 'Expense')
                                        ->where('is_active', true)
                                        ->whereNull('deleted_at'),
                                ])
                                ->columnSpan(6),

                            Textarea::make('remarks')
                                ->label('Item Remarks')
                                ->rows(1)
                                ->autosize()
                                ->maxLength(5000)
                                ->columnSpan(6),
                                ])
                                ->columnSpanFull(),

                        ])
                        ->columns(1)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add Item')
                        ->reorderable(false)
                        ->collapsible(),

                    ]),

            ]);
    }
}