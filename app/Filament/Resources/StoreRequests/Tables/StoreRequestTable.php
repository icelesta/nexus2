<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Tables;

use App\Filament\Resources\StoreRequests\Pages\ListStoreRequests;
use App\Filament\Support\Concerns\HasGlobalTransactionFilters;
use App\Models\StoreRequest;
use App\Models\ApprovalTransaction;
use App\Services\Inventory\StoreRequestService;
use App\Services\Inventory\StoreRequestAccessService;
use App\Support\Timezone\UserTimezone;

use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class StoreRequestTable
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
                    ListStoreRequests $livewire,
                ): Builder {
                    $user = auth()->user();

                    if (! $user) {
                        return $query->whereRaw('1 = 0');
                    }

                    // Apply mandatory Store Request visibility rules.
                    $query = app(StoreRequestAccessService::class)
                        ->applyVisibility($query, $user);

                    if (! $livewire->canUseGlobalTransactionFilters()) {
                        return $query;
                    }

                    // Branch is obtained through the selected Warehouse.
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
                            'store_requests.department_id',
                            $livewire->globalDepartmentFilter
                        );
                    }

                    if (filled($livewire->globalDateFrom)) {
                        $from = Carbon::parse(
                            $livewire->globalDateFrom,
                            UserTimezone::timezone()
                        )->startOfDay()->utc();

                        $query->where(
                            'store_requests.sr_date',
                            '>=',
                            $from
                        );
                    }

                    if (filled($livewire->globalDateTo)) {
                        $to = Carbon::parse(
                            $livewire->globalDateTo,
                            UserTimezone::timezone()
                        )->endOfDay()->utc();

                        $query->where(
                            'store_requests.sr_date',
                            '<=',
                            $to
                        );
                    }

                    if (filled($livewire->globalStatusFilter)) {
                        $query = self::applyDisplayStatusFilter(
                            $query,
                            $livewire->globalStatusFilter
                        );
                    }

                    return $query;
                }
            )

            ->defaultSort('sr_date', 'desc')

            ->columns([

                TextColumn::make('sr_no')
                    ->label('SR Number')
                    ->weight('bold')
                    ->copyable()
                    ->tooltip('Click to copy SR Number')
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

                TextColumn::make('requester.name')
                    ->label('Requested By')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('sr_date')
                    ->label('SR Date')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('required_date')
                    ->label('Required Date')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('warehouse.warehouse_name')
                    ->label('Warehouse')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),

                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        StoreRequest::PRIORITY_URGENT => 'danger',
                        StoreRequest::PRIORITY_NORMAL => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(function (StoreRequest $record): string {
                        if (
                            in_array($record->status, [
                                StoreRequest::STATUS_REJECTED,
                                StoreRequest::STATUS_CANCELLED,
                                StoreRequest::STATUS_DRAFT,
                                StoreRequest::STATUS_PARTIALLY_ISSUED,
                                StoreRequest::STATUS_COMPLETED,
                            ], true)
                        ) {
                            return $record->status;
                        }

                        $transaction = ApprovalTransaction::query()
                            ->with('steps')
                            ->where('document_type', 'STORE_REQUEST')
                            ->where('document_id', $record->getKey())
                            ->latest('id')
                            ->first();

                        if (! $transaction) {
                            return $record->status;
                        }

                        $approvedLevels = $transaction->steps
                            ->where('status', 'APPROVED')
                            ->pluck('approval_level');

                        if ($approvedLevels->contains(2)) {
                            return 'APPROVAL 2/2';
                        }

                        if ($approvedLevels->contains(1)) {
                            return 'APPROVAL 1/2';
                        }

                        return $record->status;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        StoreRequest::STATUS_DRAFT => 'gray',
                        StoreRequest::STATUS_WAITING_APPROVAL => 'warning',
                        'APPROVAL 1/2' => 'info',
                        'APPROVAL 2/2' => 'success',
                        StoreRequest::STATUS_APPROVED => 'success',
                        StoreRequest::STATUS_PARTIALLY_ISSUED => 'info',
                        StoreRequest::STATUS_COMPLETED => 'primary',
                        StoreRequest::STATUS_REJECTED => 'danger',
                        StoreRequest::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->placeholder('-'),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        StoreRequest::STATUS_DRAFT =>
                            StoreRequest::STATUS_DRAFT,

                        StoreRequest::STATUS_WAITING_APPROVAL =>
                            StoreRequest::STATUS_WAITING_APPROVAL,

                        'APPROVAL 1/2' => 'APPROVAL 1/2',

                        'APPROVAL 2/2' => 'APPROVAL 2/2',

                        StoreRequest::STATUS_APPROVED =>
                            StoreRequest::STATUS_APPROVED,

                        StoreRequest::STATUS_PARTIALLY_ISSUED =>
                            StoreRequest::STATUS_PARTIALLY_ISSUED,

                        StoreRequest::STATUS_COMPLETED =>
                            StoreRequest::STATUS_COMPLETED,

                        StoreRequest::STATUS_REJECTED =>
                            StoreRequest::STATUS_REJECTED,

                        StoreRequest::STATUS_CANCELLED =>
                            StoreRequest::STATUS_CANCELLED,
                    ])
                    ->query(
                        function (Builder $query, array $data): Builder {
                            if (! filled($data['value'] ?? null)) {
                                return $query;
                            }

                            return self::applyDisplayStatusFilter(
                                $query,
                                $data['value']
                            );
                        }
                    ),

                Filter::make('sr_date')
                    ->label('SR Date')
                    ->schema([
                        \Filament\Forms\Components\DatePicker::make('from')
                            ->label('From'),

                        \Filament\Forms\Components\DatePicker::make('until')
                            ->label('Until'),
                    ])
                    ->query(
                        function (
                            Builder $query,
                            array $data
                        ): Builder {
                            return $query
                                ->when(
                                    $data['from'] ?? null,
                                    fn (Builder $query, $date): Builder =>
                                        $query->where(
                                            'sr_date',
                                            '>=',
                                            Carbon::parse(
                                                $date,
                                                UserTimezone::timezone()
                                            )->startOfDay()->utc()
                                        )
                                )
                                ->when(
                                    $data['until'] ?? null,
                                    fn (Builder $query, $date): Builder =>
                                        $query->where(
                                            'sr_date',
                                            '<=',
                                            Carbon::parse(
                                                $date,
                                                UserTimezone::timezone()
                                            )->endOfDay()->utc()
                                        )
                                );
                        }
                    ),

                TrashedFilter::make(),

            ])

            ->recordActions([

                ActionGroup::make([

                    Action::make('submit')
                        ->label('Submit')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->visible(
                            fn (StoreRequest $record): bool =>
                                $record->status === StoreRequest::STATUS_DRAFT
                                && (int) $record->created_by === (int) auth()->id()
                        )
                        ->authorize(
                            fn (StoreRequest $record): bool =>
                                auth()->user()?->can('submit', $record) ?? false
                        )
                        ->action(
                            function (StoreRequest $record): void {
                                try {
                                    app(StoreRequestService::class)
                                        ->submit((int) $record->getKey());

                                    Notification::make()
                                        ->success()
                                        ->title('Store Request submitted successfully.')
                                        ->send();

                                } catch (\Throwable $e) {
                                    report($e);

                                    Notification::make()
                                        ->danger()
                                        ->title('Store Request submission failed.')
                                        ->body($e->getMessage())
                                        ->send();
                                }
                            }
                        ),

                    ViewAction::make()
                        ->label('View'),

                    EditAction::make()
                        ->label('Edit')
                        ->icon('heroicon-o-pencil-square')
                        ->visible(
                            fn (StoreRequest $record): bool =>
                                $record->status === StoreRequest::STATUS_DRAFT
                                && (int) $record->created_by === (int) auth()->id()
                        ),

                    Action::make('delete')
                        ->label('Delete')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(
                            fn (StoreRequest $record): bool =>
                                $record->status === StoreRequest::STATUS_DRAFT
                                && (int) $record->created_by === (int) auth()->id()
                        )
                        ->authorize(
                            fn (StoreRequest $record): bool =>
                                auth()->user()?->can('delete', $record) ?? false
                        )
                        ->action(
                            function (StoreRequest $record): void {
                                try {
                                    app(StoreRequestService::class)
                                        ->delete((int) $record->getKey());

                                    Notification::make()
                                        ->success()
                                        ->title('Store Request deleted successfully.')
                                        ->send();

                                } catch (\Throwable $e) {
                                    report($e);

                                    Notification::make()
                                        ->danger()
                                        ->title('Store Request deletion failed.')
                                        ->body($e->getMessage())
                                        ->send();
                                }
                            }
                        ),

                ])
                    ->label('Actions')
                    ->button()
                    ->color('warning'),

            ])

            ->toolbarActions([]);
    }

    private static function applyDisplayStatusFilter(
        Builder $query,
        string $status
    ): Builder {
        $terminalStatuses = [
            StoreRequest::STATUS_DRAFT,
            StoreRequest::STATUS_REJECTED,
            StoreRequest::STATUS_CANCELLED,
            StoreRequest::STATUS_PARTIALLY_ISSUED,
            StoreRequest::STATUS_COMPLETED,
        ];

        if ($status === 'APPROVAL 2/2') {
            $query->whereNotIn(
                'store_requests.status',
                $terminalStatuses
            );

            return self::whereApprovalLevelApproved($query, 2);
        }

        if ($status === 'APPROVAL 1/2') {
            $query->whereNotIn(
                'store_requests.status',
                $terminalStatuses
            );

            $query = self::whereApprovalLevelApproved($query, 1);

            return self::whereApprovalLevelNotApproved($query, 2);
        }

        $query->where('store_requests.status', $status);

        if (in_array($status, [
            StoreRequest::STATUS_WAITING_APPROVAL,
            StoreRequest::STATUS_APPROVED,
        ], true)) {
            $query = self::whereApprovalLevelNotApproved($query, 1);

            $query = self::whereApprovalLevelNotApproved($query, 2);
        }

        return $query;
    }

    private static function whereApprovalLevel(
        Builder $query,
        int $level,
        bool $not = false
    ): Builder {
        $callback = function (QueryBuilder $subQuery) use ($level): void {
            $subQuery
                ->selectRaw('1')
                ->from('approval_transactions as sr_at')
                ->join(
                    'approval_transaction_steps as sr_ats',
                    'sr_ats.approval_transaction_id',
                    '=',
                    'sr_at.id'
                )
                ->whereColumn(
                    'sr_at.document_id',
                    'store_requests.id'
                )
                ->where(
                    'sr_at.document_type',
                    'STORE_REQUEST'
                )
                ->whereRaw(
                    'sr_at.id = (
                        SELECT MAX(sr_latest.id)
                        FROM approval_transactions AS sr_latest
                        WHERE sr_latest.document_type = ?
                        AND sr_latest.document_id = store_requests.id
                    )',
                    ['STORE_REQUEST']
                )
                ->where(
                    'sr_ats.approval_level',
                    $level
                )
                ->where(
                    'sr_ats.status',
                    'APPROVED'
                );
        };

        return $not
            ? $query->whereNotExists($callback)
            : $query->whereExists($callback);
    }

    private static function whereApprovalLevelApproved(
        Builder $query,
        int $level
    ): Builder {
        return self::whereApprovalLevel($query, $level);
    }

    private static function whereApprovalLevelNotApproved(
        Builder $query,
        int $level
    ): Builder {
        return self::whereApprovalLevel($query, $level, true);
    }

}
