<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryAdjustments\Schemas;

use App\Models\Department;
use App\Models\InventoryAdjustmentItem;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Uom;
use App\Models\Warehouse;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;

class InventoryAdjustmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([

                Section::make('Adjustment Information')
                    ->description(
                        'Define the Warehouse, Department and Adjustment document information.'
                    )
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(12)->schema([

                            DatePicker::make('adjustment_date')
                                ->label('Adjustment Date')
                                ->default(today())
                                ->native(false)
                                ->required()
                                ->columnSpan(4),

                            Select::make('warehouse_id')
                                ->label('Warehouse')
                                ->options(function (): array {
                                    $user = auth()->user();

                                    if (! $user) {
                                        return [];
                                    }

                                    $query = Warehouse::query()
                                        ->where('is_active', true)
                                        ->whereHas('branch', fn ($q) =>
                                            $q->where('is_active', true)
                                        )
                                        ->whereHas('company', fn ($q) =>
                                            $q->where('is_active', true)
                                        );

                                    if (! $user->isSuperAdmin()) {
                                        $query
                                            ->where('company_id', $user->company_id)
                                            ->where('branch_id', $user->branch_id);
                                    }

                                    return $query
                                        ->orderBy('warehouse_name')
                                        ->pluck('warehouse_name', 'id')
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($set, $get): void {
                                    $set('department_id', null);
                                    $set('cost_center_id', null);
                                    $set('allocation_journal_coa_id', null);

                                    $items = $get('items') ?? [];

                                    foreach (array_keys($items) as $index) {
                                        $set("items.{$index}.allocation_journal_coa_id", null);
                                    }
                                })
                                ->required()
                                ->columnSpan(4),

                            Select::make('adjustment_type')
                                ->label('Adjustment Type')
                                ->options([
                                    InventoryAdjustmentItem::TYPE_INCREASE => 'Increase (+)',
                                    InventoryAdjustmentItem::TYPE_DECREASE => 'Decrease (-)',
                                ])
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, $get, $set): void {
                                    // Header COA must be selected again for the new Adjustment Type.
                                    $set('allocation_journal_coa_id', null);

                                    $items = $get('items') ?? [];

                                    foreach (array_keys($items) as $index) {
                                        $set("items.{$index}.adjustment_type", $state);
                                        $set("items.{$index}.allocation_journal_coa_id", null);
                                        $set("items.{$index}.valuation_method", null);
                                        $set("items.{$index}.unit_cost", null);
                                    }
                                })
                                ->columnSpan(4),

                            Select::make('allocation_journal_coa_id')
                                ->label('Allocation Journal')
                                ->options(function ($get): array {
                                    $warehouseId = $get('warehouse_id');
                                    $adjustmentType = $get('adjustment_type');

                                    if (! $warehouseId || ! $adjustmentType) {
                                        return [];
                                    }

                                    $warehouse = Warehouse::query()
                                        ->whereKey($warehouseId)
                                        ->where('is_active', true)
                                        ->first();

                                    if (! $warehouse) {
                                        return [];
                                    }

                                    $accountType = match ($adjustmentType) {
                                        InventoryAdjustmentItem::TYPE_INCREASE => 'Inventory',
                                        InventoryAdjustmentItem::TYPE_DECREASE => 'Expense',
                                        default => null,
                                    };

                                    if (! $accountType) {
                                        return [];
                                    }

                                    return ChartOfAccount::query()
                                        ->where('company_id', $warehouse->company_id)
                                        ->where('account_type', $accountType)
                                        ->where('is_active', true)
                                        ->orderBy('account_code')
                                        ->get()
                                        ->mapWithKeys(fn (ChartOfAccount $coa) => [
                                            $coa->id => "{$coa->account_code} - {$coa->account_name}",
                                        ])
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->required()
                                ->disabled(fn ($get): bool =>
                                    blank($get('warehouse_id')) ||
                                    blank($get('adjustment_type'))
                                )
                                ->afterStateUpdated(function ($state, $get, $set): void {
                                    $items = $get('items') ?? [];

                                    foreach (array_keys($items) as $index) {
                                        $set(
                                            "items.{$index}.allocation_journal_coa_id",
                                            $state
                                        );
                                    }
                                })
                                ->columnSpan(4),

                            Select::make('department_id')
                                ->label('Department')
                                ->options(function ($get): array {
                                    $warehouseId = $get('warehouse_id');

                                    if (! $warehouseId) {
                                        return [];
                                    }

                                    $warehouse = Warehouse::query()
                                        ->whereKey($warehouseId)
                                        ->where('is_active', true)
                                        ->first();

                                    if (! $warehouse) {
                                        return [];
                                    }

                                    return Department::query()
                                        ->where('company_id', $warehouse->company_id)
                                        ->where('branch_id', $warehouse->branch_id)
                                        ->where('is_active', true)
                                        ->orderBy('department_name')
                                        ->pluck('department_name', 'id')
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, $set): void {
                                    $set('cost_center_id', null);
                                })
                                ->required()
                                ->disabled(fn ($get): bool =>
                                    blank($get('warehouse_id'))
                                )
                                ->columnSpan(4),


                            Select::make('cost_center_id')
                                ->label('Cost Center')
                                ->options(function ($get): array {
                                    $warehouseId = $get('warehouse_id');
                                    $departmentId = $get('department_id');

                                    if (! $warehouseId || ! $departmentId) {
                                        return [];
                                    }

                                    $warehouse = Warehouse::query()
                                        ->whereKey($warehouseId)
                                        ->where('is_active', true)
                                        ->first();

                                    if (! $warehouse) {
                                        return [];
                                    }

                                    return CostCenter::query()
                                        ->where('company_id', $warehouse->company_id)
                                        ->where('branch_id', $warehouse->branch_id)
                                        ->where('department_id', $departmentId)
                                        ->where('is_active', true)
                                        ->orderBy('cost_center_code')
                                        ->get()
                                        ->mapWithKeys(fn (CostCenter $costCenter) => [
                                            $costCenter->id => "{$costCenter->cost_center_code} - {$costCenter->cost_center_name}",
                                        ])
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->live()
                                ->disabled(fn ($get): bool =>
                                    blank($get('warehouse_id')) ||
                                    blank($get('department_id'))
                                )
                                ->columnSpan(4),

                            Textarea::make('remarks')
                                ->label('Remarks')
                                ->rows(2)
                                ->maxLength(5000)
                                ->columnSpanFull(),

                        ]),
                    ]),

                Section::make('Inventory Adjustment Items')
                    ->description(
                        'Select inventory items and define the quantity and valuation method for each adjustment.'
                    )
                    ->icon('heroicon-o-cube')
                    ->extraAttributes([
                        'class' => 'nexus-inventory-adjustment-items',
                    ])
                    ->columnSpanFull()
                    ->schema([

                        Repeater::make('items')
                            ->label('Adjustment Items')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(function (array $state): string {
                                $item = filled($state['item_id'] ?? null)
                                    ? Item::query()->find($state['item_id'])
                                    : null;

                                return $item
                                    ? "{$item->item_code} - {$item->item_name}"
                                    : 'New Adjustment Item';
                            })
                            ->schema([

                                Hidden::make('id'),

                                Grid::make(12)->schema([

                                    Select::make('item_id')
                                        ->label('Inventory Item')
                                        ->searchable()
                                        ->allowHtml()
                                        ->options(function ($get): array {
                                            $warehouseId = $get('../../warehouse_id');

                                            if (! $warehouseId) {
                                                return [];
                                            }

                                            return Item::query()
                                                ->active()
                                                ->inventory()
                                                ->addSelect([
                                                    'qty_on_hand' => ItemStock::query()
                                                        ->select('qty_on_hand')
                                                        ->whereColumn('item_stocks.item_id', 'items.id')
                                                        ->where('item_stocks.warehouse_id', $warehouseId)
                                                        ->limit(1),
                                                ])
                                                ->orderBy('item_code')
                                                ->get()
                                                ->mapWithKeys(function (Item $item): array {
                                                    $code = e($item->item_code);
                                                    $name = e($item->item_name);

                                                    $qty = number_format(
                                                        (float) ($item->qty_on_hand ?? 0),
                                                        2,
                                                        '.',
                                                        ','
                                                    );

                                                    return [
                                                        $item->id => '
                                                            <div class="flex w-full items-center justify-between gap-4">
                                                                <span class="min-w-0">
                                                                    <span class="font-semibold">' . $code . '</span>
                                                                    <span class="text-gray-500"> - ' . $name . '</span>
                                                                </span>
                                                                <span class="shrink-0 text-xs font-semibold text-gray-600">
                                                                    Qty: ' . $qty . '
                                                                </span>
                                                            </div>
                                                        ',
                                                    ];
                                                })
                                                ->all();
                                        })
                                        ->getOptionLabelUsing(
                                            function ($value): ?string {
                                                $item = Item::query()->find($value);

                                                return $item
                                                    ? e("{$item->item_code} - {$item->item_name}")
                                                    : null;
                                            }
                                        )
                                        ->live()
                                        ->afterStateUpdated(
                                            function ($state, $set): void {
                                                $item = Item::query()
                                                    ->active()
                                                    ->inventory()
                                                    ->with('baseUom')
                                                    ->find($state);

                                                $set('uom_id', $item?->base_uom_id);
                                                $set('valuation_method', null);
                                                $set('unit_cost', null);
                                            }
                                        )
                                        ->required()
                                        ->columnSpan(7),

                                    Select::make('uom_id')
                                        ->label('Base UOM')
                                        ->options(function ($get): array {
                                            $item = Item::query()
                                                ->with('baseUom')
                                                ->find($get('item_id'));

                                            if (! $item?->baseUom) {
                                                return [];
                                            }

                                            return [
                                                $item->baseUom->id =>
                                                    $item->baseUom->display_name,
                                            ];
                                        })
                                        ->disabled()
                                        ->dehydrated()
                                        ->required()
                                        ->columnSpan(5),

                                    Select::make('adjustment_type')
                                        ->label('Adjustment Type')
                                        ->options([
                                            InventoryAdjustmentItem::TYPE_INCREASE => 'Increase (+)',
                                            InventoryAdjustmentItem::TYPE_DECREASE => 'Decrease (-)',
                                        ])
                                        ->default(fn ($get) => $get('../../adjustment_type'))
                                        ->disabled()
                                        ->dehydrated()
                                        ->required()
                                        ->columnSpan(4),

                                    Select::make('allocation_journal_coa_id')
                                        ->label('Allocation Journal')
                                        ->options(function ($get): array {
                                            $warehouseId = $get('../../warehouse_id');
                                            $adjustmentType = $get('../../adjustment_type');

                                            if (! $warehouseId || ! $adjustmentType) {
                                                return [];
                                            }

                                            $warehouse = Warehouse::query()
                                                ->whereKey($warehouseId)
                                                ->where('is_active', true)
                                                ->first();

                                            if (! $warehouse) {
                                                return [];
                                            }

                                            $accountType = match ($adjustmentType) {
                                                InventoryAdjustmentItem::TYPE_INCREASE => 'Inventory',
                                                InventoryAdjustmentItem::TYPE_DECREASE => 'Expense',
                                                default => null,
                                            };

                                            if (! $accountType) {
                                                return [];
                                            }

                                            return ChartOfAccount::query()
                                                ->where('company_id', $warehouse->company_id)
                                                ->where('account_type', $accountType)
                                                ->where('is_active', true)
                                                ->orderBy('account_code')
                                                ->get()
                                                ->mapWithKeys(fn (ChartOfAccount $coa) => [
                                                    $coa->id => "{$coa->account_code} - {$coa->account_name}",
                                                ])
                                                ->all();
                                        })
                                        ->getOptionLabelUsing(function ($value): ?string {
                                            if (blank($value)) {
                                                return null;
                                            }

                                            $coa = ChartOfAccount::query()->find($value);

                                            return $coa
                                                ? "{$coa->account_code} - {$coa->account_name}"
                                                : null;
                                        })
                                        ->default(fn ($get) => $get('../../allocation_journal_coa_id'))
                                        ->searchable()
                                        ->live()
                                        ->required()
                                        ->disabled(fn ($get): bool =>
                                            blank($get('../../warehouse_id')) ||
                                            blank($get('../../adjustment_type'))
                                        )
                                        ->columnSpan(4),

                                    Select::make('valuation_method')
                                        ->label('Valuation Method')
                                        ->options(function ($get): array {
                                            return match ($get('../../adjustment_type')) {
                                                InventoryAdjustmentItem::TYPE_INCREASE => [
                                                    InventoryAdjustmentItem::VALUATION_MANUAL_COST => 'Manual Unit Cost',
                                                    InventoryAdjustmentItem::VALUATION_LATEST_AVERAGE_COST => 'Latest Average Cost',
                                                ],
                                                InventoryAdjustmentItem::TYPE_DECREASE => [
                                                    InventoryAdjustmentItem::VALUATION_AVERAGE_COST => 'Average Cost',
                                                ],
                                                default => [],
                                            };
                                        })
                                        ->live()
                                        ->afterStateUpdated(
                                            fn ($set, $state) =>
                                                $state !== InventoryAdjustmentItem::VALUATION_MANUAL_COST
                                                    ? $set('unit_cost', null)
                                                    : null
                                        )
                                        ->required()
                                        ->disabled(fn ($get): bool =>
                                            blank($get('../../adjustment_type'))
                                        )
                                        ->columnSpan(4),

                                    TextInput::make('quantity')
                                        ->label('Adjustment Quantity')
                                        ->numeric()
                                        ->minValue(0.0001)
                                        ->step(0.0001)
                                        ->required()
                                        ->columnSpan(4),

                                    TextInput::make('unit_cost')
                                        ->label('Manual Unit Cost')
                                        ->numeric()
                                        ->minValue(0)
                                        ->step(0.0001)
                                        ->visible(fn ($get): bool =>
                                            $get('valuation_method') ===
                                            InventoryAdjustmentItem::VALUATION_MANUAL_COST
                                        )
                                        ->required(fn ($get): bool =>
                                            $get('valuation_method') ===
                                            InventoryAdjustmentItem::VALUATION_MANUAL_COST
                                        )
                                        ->columnSpan(4),

                                    Textarea::make('remarks')
                                        ->label('Item Remarks')
                                        ->rows(2)
                                        ->maxLength(2000)
                                        ->columnSpanFull(),

                                ]),
                            ])
                            ->columnSpanFull(),

                    ]),
            ]);
    }
}