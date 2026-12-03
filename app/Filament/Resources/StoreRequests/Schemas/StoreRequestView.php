<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class StoreRequestView
{
    public static function configure(
        Schema $schema,
    ): Schema {
        return $schema
            ->columns(1)
            ->components([

                Section::make('Store Request Information')
                    ->description('Store Request document information.')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('sr_no')
                                    ->label('SR Number')
                                    ->weight('bold')
                                    ->copyable(),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge(),

                                TextEntry::make('sr_date')
                                    ->label('SR Date')
                                    ->date('d M Y'),

                                TextEntry::make('required_date')
                                    ->label('Required Date')
                                    ->date('d M Y'),

                                TextEntry::make('priority')
                                    ->label('Priority')
                                    ->badge(),

                                TextEntry::make('purpose')
                                    ->label('Purpose / Remarks')
                                    ->placeholder('-')
                                    ->columnSpan(3),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Organization Information')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('company.company_name')
                                    ->label('Company')
                                    ->placeholder('-'),

                                TextEntry::make('department.department_name')
                                    ->label('Department')
                                    ->placeholder('-'),

                                TextEntry::make('requester.name')
                                    ->label('Requester')
                                    ->placeholder('-'),

                                TextEntry::make('warehouse.warehouse_name')
                                    ->label('Warehouse')
                                    ->placeholder('-'),

                                TextEntry::make('warehouse.warehouse_code')
                                    ->label('Warehouse Code')
                                    ->placeholder('-'),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Store Request Items')
                    ->description('Items requested through this Store Request.')
                    ->schema([
                        View::make(
                            'filament.resources.store-requests.pages.store-request-items-table-view'
                        ),
                    ])
                    ->columnSpanFull()
                    ->collapsible(false),

            ]);
    }
}