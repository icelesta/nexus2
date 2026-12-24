<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseRequisitions\Schemas;

use App\Models\ApprovalTransaction;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use App\Services\Purchasing\DocumentTimelineService;

class PurchaseRequisitionView
{
    public static function configure(
        Schema $schema,
    ): Schema {

        return $schema
            ->components([

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT HEADER
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.purchase-requisition-header'
                )
                    ->columnSpanFull(),

                View::make(
                    'filament.resources.purchase-requisitions.pages.partials.rejection-alert'
                )
                    ->viewData(fn ($record) => [
                        'rejectionStep' => $record
                            ? ApprovalTransaction::query()
                                ->where('document_type', 'MATERIAL_REQUISITION')
                                ->where('document_id', $record->getKey())
                                ->latest('id')
                                ->with([
                                    'steps' => fn ($query) => $query
                                        ->with('approver'),
                                ])
                                ->first()
                                ?->steps
                                ->where('status', 'REJECTED')
                                ->sortByDesc('acted_at')
                                ->first()
                            : null,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT TIMELINE - MR
                |--------------------------------------------------------------------------
                */

                View::make('components.purchasing.document-timeline-mr')
                    ->viewData(fn ($record) => [
                        'timeline' => app(DocumentTimelineService::class)
                            ->forPurchaseRequisition($record),
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | GENERAL INFORMATION
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.purchase-requisition-general-information'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | MATERIAL REQUISITION ITEMS
                |--------------------------------------------------------------------------
                |
                | GOLDEN READ-ONLY
                |
                | Commercial information is synchronized from AMR.
                |
                */

                /*
                |--------------------------------------------------------------------------
                | MATERIAL REQUISITION ITEMS
                |--------------------------------------------------------------------------
                |
                | The dedicated Blade view renders its own single visual header.
                | Keep it directly in the schema to remove the extra Filament
                | Section title, border and padding around the table.
                |
                | GOLDEN READ-ONLY: commercial information remains synchronized
                | from Assignment Material Requisition.
                |
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.purchase-requisition-items-table-view'
                )
                    ->columnSpanFull(),


                /*
                |--------------------------------------------------------------------------
                | APPROVAL HISTORY
                |--------------------------------------------------------------------------
                | Visual-only update.
                | Approval transaction and snapshot logic remain unchanged.
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.partials.approval-history'
                )
                    ->viewData(fn ($record) => [
                        'transaction' => $record
                            ? ApprovalTransaction::query()
                                ->where('document_type', 'MATERIAL_REQUISITION')
                                ->where('document_id', $record->getKey())
                                ->latest('id')
                                ->with([
                                    'steps' => fn ($query) => $query
                                        ->with('approver')
                                        ->orderBy('approval_level'),
                                ])
                                ->first()
                            : null,
                    ])
                    ->columnSpanFull(),



            ]);
    }
}