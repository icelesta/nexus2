<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrderResource\Pages;

use App\Filament\Resources\PurchaseOrderResource\PurchaseOrderResource;
use App\Livewire\Purchasing\PurchaseOrderItemsGrid;
use App\Services\Purchasing\DocumentTimelineService;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewPurchaseOrder extends ViewRecord
{
    /*
    |--------------------------------------------------------------------------
    | Resource
    |--------------------------------------------------------------------------
    */

    protected static string $resource = PurchaseOrderResource::class;

    /*
    |--------------------------------------------------------------------------
    | Page Content
    |--------------------------------------------------------------------------
    */

    public function content(Schema $schema): Schema
    {
        $timeline = app(DocumentTimelineService::class)
            ->forPurchaseOrder($this->record);

        return $schema
            ->columns(1)
            ->components([

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT HEADER
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.purchase-orders.pages.partials.document-header'
                )
                    ->viewData([
                        'record' => $this->record,
                    ])
                    ->extraAttributes([
                        'class' => 'po-document-header-container',
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT TIMELINE
                |--------------------------------------------------------------------------
                */

                View::make(
                    'components.purchasing.document-timeline'
                )
                    ->viewData([
                        'timeline' => $timeline,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | PURCHASE ORDER ITEMS
                |--------------------------------------------------------------------------
                |
                | Existing grid.
                | Always readonly.
                |
                */

                Livewire::make(
                    PurchaseOrderItemsGrid::class
                )
                    ->key(
                        'purchase-order-items-grid-view'
                    )
                    ->data([
                        'purchaseOrder' => $this->record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | APPROVAL HISTORY
                |--------------------------------------------------------------------------
                |
                | Existing approval history.
                | Kept separate from document timeline.
                |
                */

                View::make(
                    'filament.resources.purchase-orders.pages.partials.approval-history'
                )
                    ->viewData([
                        'record' => $this->record,
                    ])
                    ->columnSpanFull(),

            ]);
    }
}
