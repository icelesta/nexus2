<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssignmentDirectMarketResource\Schemas;

use App\Models\AssignmentDirectMarket;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\RepeatableEntry;
use Illuminate\Support\Facades\Storage;

use App\Models\ShippingAddress;
use Filament\Schemas\Components\View;

class AssignmentDirectMarketInfolist
{
    public static function configure(
        Schema $schema
    ): Schema {

        return $schema

            ->components([

                /*
                |--------------------------------------------------------------------------
                | GENERAL INFORMATION
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.assignment-direct-markets.pages.assignment-direct-market-general-information'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | PAYMENT & SHIPPING
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.assignment-direct-markets.pages.assignment-direct-market-payment-shipping'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),


                /*
                |--------------------------------------------------------------------------
                | SUPPORTING DOCUMENTS
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.assignment-direct-markets.pages.assignment-direct-market-supporting-documents'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->visible(
                        fn ($record): bool =>
                            $record->documents()->exists()
                    )
                    ->columnSpanFull(),


            ]);
    }
}
