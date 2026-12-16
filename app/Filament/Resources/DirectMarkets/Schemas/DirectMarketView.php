<?php

declare(strict_types=1);

namespace App\Filament\Resources\DirectMarkets\Schemas;

use App\Models\DirectMarket;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class DirectMarketView
{
    public static function configure(
        Schema $schema,
    ): Schema {

        return $schema

            ->columns(1)

            ->components([

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT HEADER
                |--------------------------------------------------------------------------
                */


                View::make('filament.resources.direct-markets.pages.direct-market-header')
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT TIMELINE
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.direct-markets.pages.partials.document-timeline'
                )
                    ->columnSpanFull(),


                /*
                |--------------------------------------------------------------------------
                | GENERAL INFORMATION
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.direct-markets.pages.direct-market-general-information'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | DIRECT MARKET ITEMS
                |--------------------------------------------------------------------------
                |
                | GOLDEN READ ONLY
                |
                | Horizontal table pattern follows Material Requisition.
                |
                */


                View::make(
                    'filament.resources.direct-markets.pages.direct-market-items-table-view'
                )
                    ->columnSpanFull(),

            ]);
    }
}