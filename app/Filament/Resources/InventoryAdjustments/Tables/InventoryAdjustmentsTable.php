<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryAdjustments\Tables;

use App\Filament\Resources\InventoryAdjustments\InventoryAdjustmentResource;
use App\Filament\Resources\InventoryAdjustments\Pages\ListInventoryAdjustments;
use App\Models\InventoryAdjustment;
use App\Services\Inventory\InventoryAdjustmentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Throwable;

class InventoryAdjustmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table

            /*
            |--------------------------------------------------------------------------
            | GLOBAL TRANSACTION FILTER HEADER
            |--------------------------------------------------------------------------
            */

            ->header(
                fn ($livewire) => view(
                    'filament.components.global-transaction-filters',
                    [
                        'livewire' => $livewire,
                    ],
                )
            )

            /*
            |--------------------------------------------------------------------------
            | GLOBAL TRANSACTION FILTER QUERY
            |--------------------------------------------------------------------------
            */

            ->modifyQueryUsing(
                function (
                    Builder $query,
                    ListInventoryAdjustments $livewire,
                ): Builder {

                    if (! $livewire->canUseGlobalTransactionFilters()) {
                        return $query;
                    }

                    // Branch is obtained through Warehouse.
                    if ($livewire->globalBranchFilter !== null) {
                        $query->whereHas(
                            'warehouse',
                            fn (Builder $warehouseQuery) =>
                                $warehouseQuery->where(
                                    'warehouses.branch_id',
                                    $livewire->globalBranchFilter,
                                ),
                        );
                    }

                    if ($livewire->globalDepartmentFilter !== null) {
                        $query->where(
                            'inventory_adjustments.department_id',
                            $livewire->globalDepartmentFilter,
                        );
                    }

                    if (filled($livewire->globalDateFrom)) {
                        $query->whereDate(
                            'inventory_adjustments.adjustment_date',
                            '>=',
                            $livewire->globalDateFrom,
                        );
                    }

                    if (filled($livewire->globalDateTo)) {
                        $query->whereDate(
                            'inventory_adjustments.adjustment_date',
                            '<=',
                            $livewire->globalDateTo,
                        );
                    }

                    if (filled($livewire->globalStatusFilter)) {
                        $query->where(
                            'inventory_adjustments.status',
                            $livewire->globalStatusFilter,
                        );
                    }

                    return $query;
                },
            )

            /*
            |--------------------------------------------------------------------------
            | COUNTS
            |--------------------------------------------------------------------------
            */

            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query
                    ->withCount([
                        'items',
                        'items as increase_items_count' => fn (Builder $itemQuery) =>
                            $itemQuery->where('adjustment_type', 'INCREASE'),
                        'items as decrease_items_count' => fn (Builder $itemQuery) =>
                            $itemQuery->where('adjustment_type', 'DECREASE'),
                    ])
                    ->with([
                        'warehouse.branch',
                        'department',
                        'createdBy',
                    ])
            )

            /*
            |--------------------------------------------------------------------------
            | COLUMNS
            |--------------------------------------------------------------------------
            */

            ->columns([

                TextColumn::make('adjustment_no')
                    ->label('Adjustment No.')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('adjustment_date')
                    ->label('Adjustment Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('warehouse.warehouse_name')
                    ->label('Warehouse')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->description(
                        fn (InventoryAdjustment $record): ?string =>
                            $record->warehouse?->warehouse_code
                    ),

                TextColumn::make('warehouse.branch.branch_name')
                    ->label('Branch')
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('department.department_name')
                    ->label('Department')
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('items_count')
                    ->label('Items')
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('adjustment_type')
                    ->label('Adjustment Type')
                    ->state(function (InventoryAdjustment $record): string {

                        $increase = (int) $record->increase_items_count;
                        $decrease = (int) $record->decrease_items_count;

                        if ($increase > 0 && $decrease > 0) {
                            return 'Mixed';
                        }

                        if ($increase > 0) {
                            return 'Increase';
                        }

                        if ($decrease > 0) {
                            return 'Decrease';
                        }

                        return '-';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Increase' => 'success',
                        'Decrease' => 'danger',
                        'Mixed' => 'warning',
                        default => 'gray',
                    })
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        InventoryAdjustment::STATUS_PENDING_APPROVAL => 'Waiting Approval',
                        default => str_replace('_', ' ', $state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        InventoryAdjustment::STATUS_DRAFT => 'gray',
                        InventoryAdjustment::STATUS_PENDING_APPROVAL => 'warning',
                        InventoryAdjustment::STATUS_APPROVED => 'success',
                        InventoryAdjustment::STATUS_POSTED => 'success',
                        InventoryAdjustment::STATUS_REJECTED => 'danger',
                        InventoryAdjustment::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])

            ->defaultSort('created_at', 'desc')

            /*
            |--------------------------------------------------------------------------
            | RECORD ACTIONS
            |--------------------------------------------------------------------------
            */

            ->recordActions([

                ActionGroup::make([

                    Action::make('view')
                        ->label('View')
                        ->icon('heroicon-o-eye')
                        ->color('info')
                        ->url(
                            fn (InventoryAdjustment $record): string =>
                                InventoryAdjustmentResource::getUrl(
                                    'view',
                                    ['record' => $record],
                                )
                        )
                        ->visible(
                            fn (InventoryAdjustment $record): bool =>
                                Gate::allows('view', $record)
                        ),

                    Action::make('edit')
                        ->label('Edit')
                        ->icon(
                            fn (InventoryAdjustment $record): string =>
                                $record->isDraft()
                                && Gate::allows('update', $record)
                                    ? 'heroicon-o-pencil-square'
                                    : 'heroicon-o-lock-closed'
                        )
                        ->color('warning')
                        ->url(
                            fn (InventoryAdjustment $record): string =>
                                InventoryAdjustmentResource::getUrl(
                                    'edit',
                                    ['record' => $record],
                                )
                        )
                        ->visible(
                            fn (InventoryAdjustment $record): bool =>
                                Gate::allows('view', $record)
                        )
                        ->disabled(
                            fn (InventoryAdjustment $record): bool =>
                                ! $record->isDraft()
                                || ! Gate::allows('update', $record)
                        ),

                    Action::make('submit')
                        ->label('Submit for Approval')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Submit Inventory Adjustment')
                        ->modalDescription(
                            fn (InventoryAdjustment $record): string =>
                                "Submit {$record->adjustment_no} for approval?"
                        )
                        ->modalSubmitActionLabel('Submit')
                        ->visible(
                            fn (InventoryAdjustment $record): bool =>
                                $record->isDraft()
                                && Gate::allows('submit', $record)
                        )
                        ->action(
                            function (InventoryAdjustment $record): void {
                                try {
                                    app(InventoryAdjustmentService::class)
                                        ->submit((int) $record->getKey());

                                    Notification::make()
                                        ->success()
                                        ->title('Inventory Adjustment submitted')
                                        ->body(
                                            "{$record->adjustment_no} has been submitted for approval."
                                        )
                                        ->send();
                                } catch (Throwable $exception) {
                                    Notification::make()
                                        ->danger()
                                        ->title('Unable to submit Inventory Adjustment')
                                        ->body($exception->getMessage())
                                        ->send();
                                }
                            }
                        ),

                    Action::make('cancel')
                        ->label('Cancel Adjustment')
                        ->icon(
                            fn (InventoryAdjustment $record): string =>
                                $record->isDraft()
                                && Gate::allows('cancel', $record)
                                    ? 'heroicon-o-x-circle'
                                    : 'heroicon-o-lock-closed'
                        )
                        ->color('danger')
                        ->schema([
                            Textarea::make('reason')
                                ->label('Cancellation Reason')
                                ->required()
                                ->minLength(5)
                                ->maxLength(2000)
                                ->rows(3),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Cancel Inventory Adjustment')
                        ->modalDescription(
                            fn (InventoryAdjustment $record): string =>
                                "Cancel {$record->adjustment_no}? This action cannot be undone."
                        )
                        ->modalSubmitActionLabel('Confirm Cancellation')
                        ->visible(
                            fn (InventoryAdjustment $record): bool =>
                                Gate::allows('view', $record)
                        )
                        ->disabled(
                            fn (InventoryAdjustment $record): bool =>
                                ! $record->isDraft()
                                || ! Gate::allows('cancel', $record)
                        )
                        ->action(
                            function (
                                InventoryAdjustment $record,
                                array $data,
                            ): void {
                                try {
                                    app(InventoryAdjustmentService::class)
                                        ->cancel(
                                            (int) $record->getKey(),
                                            (string) $data['reason'],
                                        );

                                    Notification::make()
                                        ->success()
                                        ->title('Inventory Adjustment cancelled')
                                        ->body(
                                            "{$record->adjustment_no} has been cancelled."
                                        )
                                        ->send();
                                } catch (Throwable $exception) {
                                    Notification::make()
                                        ->danger()
                                        ->title('Unable to cancel Inventory Adjustment')
                                        ->body($exception->getMessage())
                                        ->send();
                                }
                            }
                        ),

                ])
                    ->label('Actions')
                    ->button()
                    ->color('warning')
                    ->icon('heroicon-o-ellipsis-vertical'),

            ])

            /*
            |--------------------------------------------------------------------------
            | NO DELETE / NO BULK DELETE
            |--------------------------------------------------------------------------
            */

            ->toolbarActions([]);
    }
}