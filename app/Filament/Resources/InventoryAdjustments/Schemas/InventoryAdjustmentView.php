<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryAdjustments\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class InventoryAdjustmentView
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT INFORMATION
                |--------------------------------------------------------------------------
                */

                Section::make('Inventory Adjustment Information')
                    ->description('Stock adjustment document information.')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('adjustment_no')
                                    ->label('Adjustment Number')
                                    ->weight('bold')
                                    ->copyable(),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge(),

                                TextEntry::make('adjustment_date')
                                    ->label('Adjustment Date')
                                    ->date('d M Y'),

                                TextEntry::make('created_at')
                                    ->label('Created At')
                                    ->dateTime('d M Y H:i'),

                                TextEntry::make('remarks')
                                    ->label('Remarks')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | ORGANIZATION INFORMATION
                |--------------------------------------------------------------------------
                */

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

                                TextEntry::make('warehouse.warehouse_name')
                                    ->label('Warehouse')
                                    ->placeholder('-'),

                                TextEntry::make('warehouse.branch.branch_name')
                                    ->label('Branch')
                                    ->placeholder('-'),
                            ]),
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | ADJUSTMENT ITEMS
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.inventory-adjustments.pages.inventory-adjustment-items-table-view'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record->loadMissing([
                            'items.item',
                            'items.uom',
                            'items.stockMovement',
                        ]),
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | WORKFLOW INFORMATION
                |--------------------------------------------------------------------------
                */

                Section::make('Workflow Information')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('createdBy.name')
                                    ->label('Created By')
                                    ->placeholder('-'),

                                TextEntry::make('submittedBy.name')
                                    ->label('Submitted By')
                                    ->placeholder('-'),

                                TextEntry::make('submitted_at')
                                    ->label('Submitted At')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('approvedBy.name')
                                    ->label('Approved By')
                                    ->placeholder('-'),

                                TextEntry::make('approved_at')
                                    ->label('Approved At')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('rejectedBy.name')
                                    ->label('Rejected By')
                                    ->placeholder('-'),

                                TextEntry::make('rejection_reason')
                                    ->label('Rejection Reason')
                                    ->placeholder('-')
                                    ->columnSpan(2),

                                TextEntry::make('postedBy.name')
                                    ->label('Posted By')
                                    ->placeholder('-'),

                                TextEntry::make('posted_at')
                                    ->label('Posted At')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('cancelledBy.name')
                                    ->label('Cancelled By')
                                    ->placeholder('-'),

                                TextEntry::make('cancellation_reason')
                                    ->label('Cancellation Reason')
                                    ->placeholder('-')
                                    ->columnSpan(2),
                            ]),
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | IMMUTABLE AUDIT HISTORY
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.inventory-adjustments.pages.inventory-adjustment-audit-history'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record->loadMissing([
                            'audits.user',
                        ]),
                    ])
                    ->columnSpanFull(),

            ]);
    }
}
