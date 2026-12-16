<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Schemas;

use App\Models\GoodsIssue;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class GoodsIssueInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Goods Issue Information')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'md' => 2,
                            'xl' => 4,
                        ])->schema([

                            TextEntry::make('gi_no')
                                ->label('GI Number')
                                ->columnSpan(1),

                            TextEntry::make('gi_date')
                                ->label('GI Date')
                                ->date('d M Y')
                                ->columnSpan(1),

                            TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(
                                    fn (string $state): string => match ($state) {
                                        GoodsIssue::STATUS_DRAFT => 'gray',
                                        GoodsIssue::STATUS_COMPLETED => 'success',
                                        GoodsIssue::STATUS_CANCELLED => 'danger',
                                        default => 'gray',
                                    }
                                )
                                ->columnSpan(1),

                            TextEntry::make('warehouse.branch.branch_name')
                                ->label('Branch')
                                ->placeholder('-')
                                ->columnSpan(1),

                            TextEntry::make('department.department_name')
                                ->label('Department')
                                ->placeholder('-')
                                ->columnSpan(1),

                            TextEntry::make('warehouse.warehouse_name')
                                ->label('Warehouse')
                                ->placeholder('-')
                                ->columnSpan(1),

                            TextEntry::make('storeRequest.sr_no')
                                ->label('Source Store Request')
                                ->placeholder('-')
                                ->columnSpan(1),

                            TextEntry::make('createdBy.name')
                                ->label('Created By')
                                ->placeholder('-')
                                ->columnSpan(1),

                            TextEntry::make('remarks')
                                ->label('GI Remarks')
                                ->placeholder('-')
                                ->columnSpanFull(),
                        ]),
                    ])
                    ->columnSpanFull(),

                View::make(
                    'filament.resources.goods-issues.view-items'
                )->columnSpanFull(),

                View::make(
                    'filament.resources.goods-issues.view-activity-history'
                )->columnSpanFull(),

            ]);
    }
}