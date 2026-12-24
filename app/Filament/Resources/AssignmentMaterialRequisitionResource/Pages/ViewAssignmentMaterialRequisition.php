<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssignmentMaterialRequisitionResource\Pages;

use App\Filament\Resources\AssignmentMaterialRequisitionResource\AssignmentMaterialRequisitionResource;
use App\Livewire\Purchasing\AssignmentItemsGrid;
use App\Models\ApprovalTransaction;
use App\Models\ApprovalTransactionStep;
use App\Services\Purchasing\DocumentTimelineService;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewAssignmentMaterialRequisition extends ViewRecord
{
    protected static string $resource =
        AssignmentMaterialRequisitionResource::class;

    /*
    |--------------------------------------------------------------------------
    | Header Actions
    |--------------------------------------------------------------------------
    */

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->authorize(
                    fn (): bool =>
                        auth()->user()->can(
                            'update',
                            $this->record
                        )
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Approval Transaction
    |--------------------------------------------------------------------------
    |
    | AMR reuses the approval transaction belonging to its parent MR.
    |
    */

    protected function getApprovalTransaction(): ?ApprovalTransaction
    {
        $purchaseRequisitionId = $this->record->purchase_requisition_id;

        if (! $purchaseRequisitionId) {
            return null;
        }

        return ApprovalTransaction::query()
            ->with([
                'steps' => fn ($query) =>
                    $query
                        ->with('approver')
                        ->orderBy('approval_level'),
            ])
            ->where('document_type', 'MATERIAL_REQUISITION')
            ->where('document_id', $purchaseRequisitionId)
            ->latest('id')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Rejected Approval Step
    |--------------------------------------------------------------------------
    */

    protected function getRejectedApprovalStep(
        ?ApprovalTransaction $transaction
    ): ?ApprovalTransactionStep {
        if (! $transaction) {
            return null;
        }

        return $transaction->steps
            ->where('status', 'REJECTED')
            ->sortByDesc('acted_at')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Page Content
    |--------------------------------------------------------------------------
    */

    public function content(Schema $schema): Schema
    {
        $transaction = $this->getApprovalTransaction();

        $rejectionStep = $this->getRejectedApprovalStep(
            $transaction
        );

        $components = [
            /*
            |--------------------------------------------------------------------------
            | ERP DOCUMENT HEADER
            |--------------------------------------------------------------------------
            */

            View::make(
                'filament.resources.assignment-material-requisitions.pages.partials.document-header'
            )
                ->viewData([
                    'record' => $this->record,
                ])
                ->columnSpanFull(),
        ];

        /*
        |--------------------------------------------------------------------------
        | REJECTION ALERT
        |--------------------------------------------------------------------------
        */

        if ($rejectionStep) {
            $components[] = View::make(
                'filament.resources.assignment-material-requisitions.pages.partials.rejection-alert'
            )
                ->viewData([
                    'record' => $this->record,
                    'rejectionStep' => $rejectionStep,
                ])
                ->columnSpanFull();
        }

        /*
        |--------------------------------------------------------------------------
        | DOCUMENT TIMELINE
        |--------------------------------------------------------------------------
        */

        $components[] = View::make(
            'components.purchasing.document-timeline-amr'
        )
            ->viewData([
                'timeline' => app(DocumentTimelineService::class)
                    ->forAssignmentMaterialRequisition($this->record),
            ])
            ->columnSpanFull();

        /*
        |--------------------------------------------------------------------------
        | GENERAL INFORMATION
        |--------------------------------------------------------------------------
        */

        $components[] = $this->getInfolistContentComponent();

        /*
        |--------------------------------------------------------------------------
        | ASSIGNMENT ITEMS
        |--------------------------------------------------------------------------
        |
        | Read-only on View page.
        |
        */

        $components[] = Livewire::make(
            AssignmentItemsGrid::class
        )
            ->key('assignment-items-grid')
            ->data([
                'assignment' => $this->getRecord(),
                'readonly' => true,
            ])
            ->columnSpanFull();

        /*
        |--------------------------------------------------------------------------
        | APPROVAL HISTORY
        |--------------------------------------------------------------------------
        */

        if ($transaction) {
            $components[] = View::make(
                'filament.resources.assignment-material-requisitions.pages.partials.approval-history'
            )
                ->viewData([
                    'transaction' => $transaction,
                ])
                ->columnSpanFull();
        }

        return $schema
            ->columns(1)
            ->components($components);
    }
}