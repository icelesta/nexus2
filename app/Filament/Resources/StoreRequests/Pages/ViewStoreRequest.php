<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Pages;

use App\Filament\Resources\StoreRequests\StoreRequestResource;
use App\Models\ApprovalTransaction;
use App\Models\StoreRequest;
use App\Services\Inventory\StoreRequestService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use App\Models\User;
use App\Services\Approval\ApprovalTransactionService;

use App\Models\StoreRequestItem;
use App\Services\Inventory\StoreRequestItemService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ViewStoreRequest extends ViewRecord
{
    protected static string $resource = StoreRequestResource::class;


    protected function getHeaderActions(): array
    {
        return [

            Action::make('adjustRequestQty')
                ->label('Adjust Request Qty')
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->modalHeading('Reduce Store Request Quantity')
                ->modalDescription(
                    'Department Head may only reduce the requested quantity before Level 1 approval.'
                )
                ->modalSubmitActionLabel('Save Reduced Qty')
                ->form([
                    Select::make('item_id')
                        ->label('Store Request Item')
                        ->options(function (): array {
                            return $this->record
                                ->items()
                                ->with(['item', 'uom'])
                                ->get()
                                ->mapWithKeys(fn (StoreRequestItem $item): array => [
                                    $item->id => sprintf(
                                        '%s — %s | Current Qty: %s %s',
                                        $item->item?->item_code ?? '-',
                                        $item->item?->item_name ?? '-',
                                        $item->request_qty,
                                        $item->uom?->uom_code ?? '',
                                    ),
                                ])
                                ->all();
                        })
                        ->required()
                        ->searchable(),

                    TextInput::make('request_qty')
                        ->label('New Request Qty')
                        ->numeric()
                        ->required()
                        ->minValue(0.0001)
                        ->step(0.0001)
                        ->helperText(
                            'New quantity must be lower than the current Request Qty.'
                        ),
                ])
                ->visible(fn (): bool => $this->canCurrentUserReduceRequestQty())
                ->action(function (array $data): void {
                    try {
                        $item = StoreRequestItem::query()
                            ->where('store_request_id', $this->record->getKey())
                            ->findOrFail((int) $data['item_id']);

                        app(StoreRequestItemService::class)
                            ->reduceRequestQtyByDepartmentHead(
                                $item,
                                $data['request_qty'],
                            );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Request Qty reduced successfully.')
                            ->send();

                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Unable to reduce Request Qty')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),

            Action::make('approve')
                ->label('Approve')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Approve Store Request')
                ->modalDescription(
                    'Are you sure you want to approve this Store Request?'
                )
                ->modalSubmitActionLabel('Confirm Approval')
                ->visible(fn (): bool => $this->canCurrentUserApprove())
                ->action(function (): void {
                    try {
                        $transaction = $this->getApprovalTransaction();
                        $user = auth()->user();

                        if (
                            ! $transaction
                            || ! $user instanceof User
                            || $this->record->status !== StoreRequest::STATUS_WAITING_APPROVAL
                        ) {
                            throw new \RuntimeException(
                                'Store Request is no longer available for approval.'
                            );
                        }

                        $approvalService = app(ApprovalTransactionService::class);

                        if (! $approvalService->canApprove($transaction, $user)) {
                            throw new \RuntimeException(
                                'You are not authorized to approve this Store Request.'
                            );
                        }

                        $approvalService->approve(
                            $transaction,
                            $user,
                            'Approved from Store Request UI.'
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Store Request approved successfully.')
                            ->send();

                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Unable to approve Store Request')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),

            Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Textarea::make('remarks')
                        ->label('Rejection Reason')
                        ->required()
                        ->minLength(3)
                        ->maxLength(1000)
                        ->rows(5),
                ])
                ->requiresConfirmation()
                ->modalHeading('Reject Store Request')
                ->modalDescription(
                    'Please provide the reason for rejecting this Store Request.'
                )
                ->modalSubmitActionLabel('Confirm Rejection')
                ->visible(fn (): bool => $this->canCurrentUserApprove())
                ->action(function (array $data): void {
                    try {
                        $transaction = $this->getApprovalTransaction();
                        $user = auth()->user();

                        if (
                            ! $transaction
                            || ! $user instanceof User
                            || $this->record->status !== StoreRequest::STATUS_WAITING_APPROVAL
                        ) {
                            throw new \RuntimeException(
                                'Store Request is no longer available for rejection.'
                            );
                        }

                        $approvalService = app(ApprovalTransactionService::class);

                        if (! $approvalService->canApprove($transaction, $user)) {
                            throw new \RuntimeException(
                                'You are not authorized to reject this Store Request.'
                            );
                        }

                        $approvalService->reject(
                            $transaction,
                            $user,
                            $data['remarks'] ?? null
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Store Request rejected successfully.')
                            ->send();

                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Unable to reject Store Request')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),

            Action::make('cancel')
                ->label('Cancel Store Request')
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->modalHeading('Cancel Store Request')
                ->modalDescription(
                    'Please provide the reason for cancelling this Store Request.'
                )
                ->modalSubmitActionLabel('Confirm Cancellation')
                ->form([
                    Textarea::make('reason')
                        ->label('Cancellation Reason')
                        ->required()
                        ->rows(4)
                        ->maxLength(2000),
                ])
                ->visible(
                    fn (): bool => $this->record instanceof StoreRequest
                        && $this->record->canCancel()
                )
                ->authorize('cancel')
                ->action(function (array $data): void {
                    try {
                        app(StoreRequestService::class)->cancel(
                            (int) $this->record->getKey(),
                            $data['reason'],
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Store Request cancelled successfully.')
                            ->send();

                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Store Request cancellation failed.')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),

            Action::make('print')
                ->label('Print SR')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => StoreRequestResource::getUrl(
                    'print',
                    ['record' => $this->record],
                ))
                ->openUrlInNewTab(),
        ];
    }

    protected function canCurrentUserApprove(): bool
    {
        if (
            ! $this->record instanceof StoreRequest
            || $this->record->status !== StoreRequest::STATUS_WAITING_APPROVAL
        ) {
            return false;
        }

        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        $transaction = $this->getApprovalTransaction();

        if (! $transaction) {
            return false;
        }

        return app(ApprovalTransactionService::class)
            ->canApprove($transaction, $user);
    }

    protected function canCurrentUserReduceRequestQty(): bool
    {
        if (
            ! $this->record instanceof StoreRequest
            || $this->record->status !== StoreRequest::STATUS_WAITING_APPROVAL
        ) {
            return false;
        }

        $user = auth()->user();

        if (! $user instanceof User || ! $user->is_active) {
            return false;
        }

        // User must have an active Dept Head role.
        $isDepartmentHead = $user->roles()
            ->where('roles.name', 'Dept Head')
            ->where('roles.guard_name', 'web')
            ->where('roles.is_active', true)
            ->exists();

        if (! $isDepartmentHead) {
            return false;
        }

        // Department Head must belong to the same company and department.
        if (
            (int) $user->company_id !== (int) $this->record->company_id
            || (int) $user->department_id !== (int) $this->record->department_id
        ) {
            return false;
        }

        $transaction = $this->getApprovalTransaction();

        if (
            ! $transaction
            || $transaction->status !== 'PENDING'
            || (int) $transaction->current_level !== 1
        ) {
            return false;
        }

        $approvalService = app(ApprovalTransactionService::class);

        $currentStep = $approvalService->getCurrentStep($transaction);

        if (
            ! $currentStep
            || $currentStep->status !== 'PENDING'
            || (int) $currentStep->approval_level !== 1
        ) {
            return false;
        }

        // Reuse existing explicit approver authorization.
        return $approvalService->canApprove($transaction, $user);
    }


    protected function getApprovalTransaction(): ?ApprovalTransaction
    {
        return ApprovalTransaction::query()
            ->with([
                'steps' => fn ($query) => $query
                    ->with('approver')
                    ->orderBy('approval_level'),
            ])
            ->where('document_type', 'STORE_REQUEST')
            ->where('document_id', $this->record->getKey())
            ->latest('id')
            ->first();
    }

    protected function getRejectedApprovalStep()
    {
        $transaction = $this->getApprovalTransaction();

        if (! $transaction) {
            return null;
        }

        return $transaction->steps
            ->where('status', 'REJECTED')
            ->sortByDesc('acted_at')
            ->first();
    }

    protected function getActivityAudits()
    {
        return $this->record
            ->audits()
            ->with([
                'user',
                'storeRequestItem.item',
                'storeRequestItem.uom',
                'storeRequest.company',
                'storeRequest.department',
                'storeRequest.warehouse',
                'storeRequest.requester',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                View::make(
                    'filament.resources.store-requests.pages.partials.rejection-alert'
                )
                    ->viewData(fn (): array => [
                        'rejectionStep' => $this->getRejectedApprovalStep(),
                    ])
                    ->visible(
                        fn (): bool => $this->getRejectedApprovalStep() !== null
                    )
                    ->columnSpanFull(),

                $this->getInfolistContentComponent(),

                View::make(
                    'filament.resources.store-requests.pages.partials.approval-history'
                )
                    ->viewData(fn (): array => [
                        'steps' => $this->getApprovalTransaction()?->steps ?? collect(),
                    ])
                    ->visible(
                        fn (): bool => $this->getApprovalTransaction() !== null
                    )
                    ->columnSpanFull(),

                View::make(
                    'filament.resources.store-requests.pages.partials.activity-history'
                )
                    ->viewData(fn (): array => [
                        'audits' => $this->getActivityAudits(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}