<?php

namespace App\Filament\Resources\AssignmentMaterialRequisitionResource\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use App\Support\Timezone\UserTimezone;
use Filament\Schemas\Components\View;

class AssignmentMaterialRequisitionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                /*
                |--------------------------------------------------------------------------
                | HEADER INFORMATION
                |--------------------------------------------------------------------------
                |
                | Assignment Information + Material Requisition Information
                | are intentionally displayed side-by-side.
                |
                */

                 View::make(
                    'filament.resources.assignment-material-requisitions.pages.assignment-material-requisition-general-information'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | SUPPORTING DOCUMENTS
                |--------------------------------------------------------------------------
                |
                | Read-only supporting documents for AMR.
                |
                | Documents remain attached to AMR only.
                | They are NOT propagated to PO or other transactions.
                |
                | Users can:
                | - View / Open
                | - Download
                |
                | Users cannot:
                | - Edit
                | - Delete
                | - Upload
                |
                */

                View::make(
                    'filament.resources.assignment-material-requisitions.pages.assignment-material-requisition-supporting-documents'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | AUDIT + SHIPPING ADDRESS
                |--------------------------------------------------------------------------
                |
                | These two sections are also displayed side-by-side.
                |
                */

                View::make(
                    'filament.resources.assignment-material-requisitions.pages.assignment-material-requisition-audit-shipping'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

            ]);
    }
}