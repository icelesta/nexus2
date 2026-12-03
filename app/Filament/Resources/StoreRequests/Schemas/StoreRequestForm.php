<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Schemas;

use App\Models\Item;
use App\Models\StoreRequest;
use App\Models\ItemStock;
use App\Models\Uom;
use App\Models\Warehouse;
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
                        'Select the warehouse and specify the required date and request priority.'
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
                                    ->columnSpan(4),

                                DatePicker::make('required_date')
                                    ->label('Required Date')
                                    ->native(false)
                                    ->minDate(today())
                                    ->required()
                                    ->columnSpan(4),

                                Select::make('priority')
                                    ->label('Priority')
                                    ->options([
                                        'NORMAL' => 'Normal',
                                        'URGENT' => 'Urgent',
                                    ])
                                    ->default('NORMAL')
                                    ->required()
                                    ->columnSpan(4),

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
                    ->columnSpanFull()
                    ->schema([


                    Repeater::make('items')
                        ->label('Request Items')
                        ->schema([

                            Hidden::make('id'),

                            Hidden::make('item_id')
                                ->required(),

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
                                ->columnSpan(3),

                    Actions::make([
                        Action::make('selectItem')
                            ->label('Items')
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

                                    $schemaSet('item_id', $itemId);

                                    $schemaSet(
                                        'item_display',
                                        "{$item->item_code} - {$item->item_name}"
                                    );

                                    $schemaSet('uom_id', (int) $item->base_uom_id);

                                    $schemaSet('available_stock', $availableStock);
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
                                ->required()
                                ->columnSpan(2),

                            Textarea::make('remarks')
                                ->label('Item Remarks')
                                ->rows(1)
                                ->autosize()
                                ->maxLength(5000)
                                ->columnSpan(2),

                        ])
                        ->columns(12)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add Item')
                        ->reorderable(false)
                        ->collapsible(),

                    ]),

            ]);
    }
}