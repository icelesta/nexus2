<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Tables;

use App\Filament\Resources\GoodsIssues\Pages\ListGoodsIssues;
use App\Filament\Resources\GoodsIssues\GoodsIssueResource;
use App\Models\GoodsIssue;
use App\Services\Inventory\GoodsIssueAccessService;
use App\Services\Inventory\GoodsIssueService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GoodsIssueTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->header(
                fn ($livewire) => view(
                    'filament.components.global-transaction-filters',
                    [
                        'livewire' => $livewire,
                    ]
                )
            )
            ->modifyQueryUsing(
                function (
                    Builder $query,
                    ListGoodsIssues $livewire,
                ): Builder {
                    $user = auth()->user();

                    if (! $user) {
                        return $query->whereRaw('1 = 0');
                    }

                    $query = app(GoodsIssueAccessService::class)
                        ->applyVisibility($query, $user);

                    if (! $livewire->canUseGlobalTransactionFilters()) {
                        return $query;
                    }

                    if ($livewire->globalBranchFilter !== null) {
                        $query->whereHas(
                            'warehouse',
                            fn (Builder $warehouseQuery) =>
                                $warehouseQuery->where(
                                    'branch_id',
                                    $livewire->globalBranchFilter
                                )
                        );
                    }

                    if ($livewire->globalDepartmentFilter !== null) {
                        $query->where(
                            'goods_issues.department_id',
                            $livewire->globalDepartmentFilter
                        );
                    }

                    if (filled($livewire->globalDateFrom)) {
                        $query->whereDate(
                            'goods_issues.gi_date',
                            '>=',
                            $livewire->globalDateFrom
                        );
                    }

                    if (filled($livewire->globalDateTo)) {
                        $query->whereDate(
                            'goods_issues.gi_date',
                            '<=',
                            $livewire->globalDateTo
                        );
                    }

                    if (filled($livewire->globalStatusFilter)) {
                        $query->where(
                            'goods_issues.status',
                            $livewire->globalStatusFilter
                        );
                    }

                    return $query;
                }
            )
            ->defaultSort('gi_date', 'desc')
            ->columns([
                TextColumn::make('gi_no')
                    ->label('GI Number')
                    ->weight('bold')
                    ->copyable()
                    ->tooltip('Click to copy GI Number')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('warehouse.branch.branch_name')
                    ->label('Branch')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('department.department_name')
                    ->label('Department')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('storeRequest.sr_no')
                    ->label('Store Request')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('warehouse.warehouse_name')
                    ->label('Warehouse')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('gi_date')
                    ->label('GI Date')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        GoodsIssue::STATUS_DRAFT => 'gray',
                        GoodsIssue::STATUS_AWAITING_RECEIPT => 'warning',
                        GoodsIssue::STATUS_COMPLETED => 'success',
                        GoodsIssue::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('view')
                        ->label('View')
                        ->icon('heroicon-o-eye')
                        ->color('info')
                        ->url(
                            fn (GoodsIssue $record): string =>
                                GoodsIssueResource::getUrl('view', [
                                    'record' => $record,
                                ])
                        )
                        ->visible(
                            fn (GoodsIssue $record): bool =>
                                auth()->user()?->can('view', $record) ?? false
                        ),

                    Action::make('edit')
                        ->label('Edit')
                        ->icon('heroicon-o-pencil-square')
                        ->color('warning')
                        ->url(
                            fn (GoodsIssue $record): string =>
                                GoodsIssueResource::getUrl('edit', [
                                    'record' => $record,
                                ])
                        )
                        ->visible(
                            fn (GoodsIssue $record): bool =>
                                $record->status === GoodsIssue::STATUS_DRAFT
                                && (auth()->user()?->can('update', $record) ?? false)
                        ),



                    Action::make('readyForHandover')
                        ->label('Ready for Handover')
                        ->icon('heroicon-o-qr-code')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Ready for Handover')
                        ->modalDescription(
                            'This action will lock the Goods Issue and generate a recipient QR code. Inventory stock will only be posted after the recipient confirms receipt.'
                        )
                        ->modalSubmitActionLabel('Generate QR')
                        ->modalCancelActionLabel('Keep Draft')
                        ->action(function (GoodsIssue $record): void {
                            app(GoodsIssueService::class)->prepareForHandover(
                                (int) $record->id,
                                (int) auth()->id(),
                            );

                            Notification::make()
                                ->success()
                                ->title('QR Code Generated')
                                ->body(
                                    "Goods Issue {$record->gi_no} is ready for handover. Open View QR to display the recipient QR code."
                                )
                                ->send();
                        })
                        ->visible(
                            fn (GoodsIssue $record): bool =>
                                $record->status === GoodsIssue::STATUS_DRAFT
                                && (auth()->user()?->can('complete', $record) ?? false)
                        ),

                    Action::make('viewQr')
                        ->label('View QR')
                        ->icon('heroicon-o-qr-code')
                        ->color('info')
                        ->url(
                            fn (GoodsIssue $record): string =>
                                route('admin.goods-issues.qr', [
                                    'goodsIssue' => $record->id,
                                ])
                        )
                        ->openUrlInNewTab()
                        ->visible(
                            fn (GoodsIssue $record): bool =>
                                filled($record->qr_code_path)
                                && filled($record->qr_token_hash)
                                && (auth()->user()?->can('view', $record) ?? false)
                        ),


                    Action::make('delete')
                        ->label('Delete')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Delete Goods Issue')
                        ->modalDescription(
                            'This will permanently delete this DRAFT Goods Issue and its items. Audit history will be preserved. No inventory stock or Store Request quantities will be changed. This action cannot be undone.'
                        )
                        ->modalSubmitActionLabel('Confirm Deletion')
                        ->modalCancelActionLabel('Keep Draft')
                        ->action(
                            function (GoodsIssue $record): void {
                                $giNo = $record->gi_no;

                                app(GoodsIssueService::class)->delete(
                                    (int) $record->id,
                                    (int) auth()->id(),
                                );

                                Notification::make()
                                    ->success()
                                    ->title('Goods Issue Deleted')
                                    ->body(
                                        "Goods Issue {$giNo} has been deleted successfully."
                                    )
                                    ->send();
                            }
                        )
                        ->visible(
                            fn (GoodsIssue $record): bool =>
                                $record->status === GoodsIssue::STATUS_DRAFT
                                && (auth()->user()?->can('delete', $record) ?? false)
                        ),                        

                    Action::make('cancel')
                        ->label('Cancel')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->schema([
                            Textarea::make('cancellation_reason')
                                ->label('Cancellation Reason')
                                ->placeholder(
                                    'Enter the reason for cancelling this Goods Issue...'
                                )
                                ->rows(3)
                                ->maxLength(5000)
                                ->required(),
                        ])
                        ->modalHeading('Cancel Goods Issue')
                        ->modalDescription(
                            'This action will permanently change the document status to CANCELLED. This operation cannot be undone.'
                        )
                        ->modalSubmitActionLabel('Confirm Cancellation')
                        ->modalCancelActionLabel('Keep Draft')
                        ->action(
                            function (
                                GoodsIssue $record,
                                array $data,
                            ): void {
                                app(GoodsIssueService::class)->cancel(
                                    (int) $record->id,
                                    (string) $data['cancellation_reason'],
                                    (int) auth()->id(),
                                );

                                Notification::make()
                                    ->success()
                                    ->title('Goods Issue Cancelled')
                                    ->body(
                                        "Goods Issue {$record->gi_no} has been cancelled successfully."
                                    )
                                    ->send();
                            }
                        )
                        ->visible(
                            fn (GoodsIssue $record): bool =>
                                $record->status === GoodsIssue::STATUS_DRAFT
                                && (auth()->user()?->can('cancel', $record) ?? false)
                        ),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->button()
                    ->color('warning'),
            ])
            ->toolbarActions([]);
    }
}