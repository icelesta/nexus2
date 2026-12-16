<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Schemas;

use App\Models\GoodsIssue;
use App\Models\StoreRequest;
use App\Models\StoreRequestItem;
use App\Models\User;
use App\Services\Inventory\GoodsIssueAccessService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Components\Utilities\Get;

class GoodsIssueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Goods Issue Information')
                    ->description(
                        'Create Goods Issue from an approved Store Request.'
                    )
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('gi_no')
                                    ->label('GI Number')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->placeholder('Generated automatically'),

                                Select::make('store_request_id')
                                    ->label('Source Store Request')
                                    ->options(
                                        fn (): array =>
                                            self::getEligibleStoreRequests()
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->required()
                                    ->disabled(
                                        fn (?GoodsIssue $record): bool =>
                                            $record !== null
                                    )
                                    ->afterStateUpdated(
                                        function ($state, $set): void {
                                            self::loadStoreRequestItems(
                                                $state,
                                                $set,
                                            );
                                        }
                                    ),

                                Textarea::make('remarks')
                                    ->label('GI Remarks')
                                    ->rows(3)
                                    ->maxLength(5000)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Goods Issue Items')
                    ->description(
                        'Issue quantities must not exceed the outstanding quantities of the selected Store Request.'
                    )
                    ->schema([
                        Repeater::make('items')
                            ->label('Items')
                            ->schema([
                                Select::make('store_request_item_id')
                                    ->label('Select Store Request Item')
                                    ->searchable()
                                    ->required()
                                    ->columnSpanFull()
                                    ->dehydratedWhenHidden()

                                    ->visible(
                                        fn (?GoodsIssue $record): bool =>
                                            $record !== null
                                    )
                                    ->dehydratedWhenHidden()
                                    ->options(
                                        fn (Get $get, ?GoodsIssue $record): array =>
                                            self::getStoreRequestItemOptions(
                                                $get('../../store_request_id')
                                                    ?? $record?->store_request_id
                                            )
                                    )
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->live()
                                    ->afterStateUpdated(
                                        function ($state, Set $set): void {
                                            self::loadSelectedStoreRequestItem(
                                                $state,
                                                $set,
                                            );
                                        }
                                    ),

                                TextInput::make('item_display')
                                    ->label('Item')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpan(3),

                                TextInput::make('uom_display')
                                    ->label('UOM')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpan(1),

                                TextInput::make('request_qty')
                                    ->label('Request Qty')
                                    ->numeric()
                                    ->formatStateUsing(
                                        fn ($state): ?string => filled($state)
                                            ? self::formatQuantity($state)
                                            : null
                                    )                                    
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpan(2),

                                TextInput::make('issued_qty')
                                    ->label('Previously Issued')
                                    ->numeric()
                                    ->formatStateUsing(
                                        fn ($state): ?string => filled($state)
                                            ? self::formatQuantity($state)
                                            : null
                                    )                                    
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpan(2),

                                TextInput::make('outstanding_qty')
                                    ->label('Outstanding Qty')
                                    ->numeric()
                                    ->formatStateUsing(
                                        fn ($state): ?string => filled($state)
                                            ? self::formatQuantity($state)
                                            : null
                                    )                                    
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpan(2),

                                TextInput::make('issue_qty')
                                    ->label('Issue Qty')
                                    ->numeric()
                                    ->formatStateUsing(
                                        fn ($state): ?string => filled($state)
                                            ? self::formatQuantity($state)
                                            : null
                                    )                                    
                                    ->minValue(0.0001)
                                    ->maxValue(
                                        fn ($get): ?float =>
                                            filled($get('outstanding_qty'))
                                                ? (float) $get('outstanding_qty')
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
                                    ->columnSpanFull(),
                            ])
                            ->columns(12)
                            ->defaultItems(0)
                            ->minItems(1)
                            ->addable(
                                fn (?GoodsIssue $record): bool =>
                                    $record !== null
                            )
                            ->deletable(
                                fn (?GoodsIssue $record): bool =>
                                    $record !== null
                            )
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected static function formatQuantity(mixed $value): string
    {
        $formatted = number_format((float) $value, 4, '.', '');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    }    

    protected static function getEligibleStoreRequests(): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return [];
        }

        if (
            ! $actor->isSuperAdmin()
            && (
                ! $actor->is_active
                || ! $actor->company_id
                || ! $actor->branch_id
            )
        ) {
            return [];
        }

        $query = StoreRequest::query()
            ->with([
                'warehouse.branch',
                'department',
            ])
            ->whereIn('status', [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ])
            ->whereHas(
                'warehouse',
                fn (Builder $query) =>
                    $query->where('is_active', true)
            )
            ->whereHas(
                'warehouse.branch',
                fn (Builder $query) =>
                    $query->where('is_active', true)
            );

        if (! $actor->isSuperAdmin()) {
            $query
                ->where('company_id', $actor->company_id)
                ->whereHas(
                    'warehouse',
                    fn (Builder $query) =>
                        $query
                            ->where('company_id', $actor->company_id)
                            ->where('branch_id', $actor->branch_id)
                );
        }

        $accessService = app(GoodsIssueAccessService::class);

        return $query
            ->orderByDesc('sr_date')
            ->get()
            ->filter(
                fn (StoreRequest $storeRequest): bool =>
                    $accessService->canOperateStoreRequest(
                        $storeRequest,
                        $actor
                    )
            )
            ->mapWithKeys(
                fn (StoreRequest $storeRequest): array => [
                    $storeRequest->id => sprintf(
                        '%s | %s | %s',
                        $storeRequest->sr_no,
                        $storeRequest->warehouse?->branch?->branch_name ?? '-',
                        $storeRequest->warehouse?->warehouse_name ?? '-',
                    ),
                ]
            )
            ->all();
    }

    protected static function getStoreRequestItemOptions(
        mixed $storeRequestId,
    ): array {
        $actor = auth()->user();

        if (
            ! $actor instanceof User
            || ! filled($storeRequestId)
        ) {
            return [];
        }

        $storeRequest = StoreRequest::query()
            ->with([
                'warehouse.branch',
                'items.item',
                'items.uom',
            ])
            ->find((int) $storeRequestId);

        if (
            ! $storeRequest
            || ! app(GoodsIssueAccessService::class)
                ->canOperateStoreRequest($storeRequest, $actor)
            || ! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)
        ) {
            return [];
        }

        return $storeRequest->items
            ->mapWithKeys(fn ($item): array => [
                $item->id => sprintf(
                    '%s - %s | Outstanding: %s',
                    $item->item?->item_code ?? '-',
                    $item->item?->item_name ?? '-',
                    self::formatQuantity($item->outstanding_qty),
                ),
            ])
            ->all();
    }

    protected static function loadSelectedStoreRequestItem(
        mixed $storeRequestItemId,
        Set $set,
    ): void {
        $set('item_display', null);
        $set('uom_display', null);
        $set('request_qty', null);
        $set('issued_qty', null);
        $set('outstanding_qty', null);
        $set('issue_qty', null);
        $set('remarks', null);

        $actor = auth()->user();

        if (
            ! $actor instanceof User
            || ! filled($storeRequestItemId)
        ) {
            return;
        }

        $item = StoreRequestItem::query()
            ->with([
                'storeRequest.warehouse.branch',
                'item',
                'uom',
            ])
            ->find((int) $storeRequestItemId);

        $storeRequest = $item?->storeRequest;

        if (
            ! $item
            || ! $storeRequest
            || ! app(GoodsIssueAccessService::class)
                ->canOperateStoreRequest($storeRequest, $actor)
            || ! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)
            || (float) $item->outstanding_qty <= 0
        ) {
            return;
        }

        $set(
            'item_display',
            sprintf(
                '%s - %s',
                $item->item?->item_code ?? '-',
                $item->item?->item_name ?? '-',
            )
        );

        $set(
            'uom_display',
            $item->uom?->uom_code
                ?? $item->uom?->uom_name
                ?? '-'
        );

        $set('request_qty', self::formatQuantity($item->request_qty));
        $set('issued_qty', self::formatQuantity($item->issued_qty));
        $set('outstanding_qty', self::formatQuantity($item->outstanding_qty));
        $set('issue_qty', self::formatQuantity($item->outstanding_qty));
        $set('remarks', $item->remarks);
    }

    protected static function loadStoreRequestItems(
        mixed $storeRequestId,
        callable $set,
    ): void {
        $set('items', []);
        $set('remarks', null);

        if (! filled($storeRequestId)) {
            return;
        }

        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        $storeRequest = StoreRequest::query()
            ->with([
                'warehouse.branch',
                'items.item',
                'items.uom',
            ])
            ->find((int) $storeRequestId);

        if (
            ! $storeRequest
            || ! app(GoodsIssueAccessService::class)
                ->canOperateStoreRequest($storeRequest, $actor)
            || ! in_array($storeRequest->status, [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
            ], true)
        ) {
            return;
        }

        // Copy Header Remarks from source Store Request.
        $set('remarks', $storeRequest->purpose);

        $items = $storeRequest->items
            ->filter(
                fn ($item): bool =>
                    (float) $item->outstanding_qty > 0
            )
            ->map(
                fn ($item): array => [
                    'store_request_item_id' => $item->id,

                    'item_display' => sprintf(
                        '%s - %s',
                        $item->item?->item_code ?? '-',
                        $item->item?->item_name ?? '-',
                    ),

                    'uom_display' =>
                        $item->uom?->uom_code
                        ?? $item->uom?->uom_name
                        ?? '-',

                        'request_qty' => self::formatQuantity($item->request_qty),
                        'issued_qty' => self::formatQuantity($item->issued_qty),
                        'outstanding_qty' => self::formatQuantity($item->outstanding_qty),
                        'issue_qty' => self::formatQuantity($item->outstanding_qty),
                        'remarks' => $item->remarks,
                ]
            )
            ->values()
            ->all();

        $set('items', $items);
    }

}