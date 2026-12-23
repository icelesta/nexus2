<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryAdjustments\Pages;

use App\Filament\Resources\InventoryAdjustments\InventoryAdjustmentResource;
use App\Models\ApprovalTransaction;
use App\Models\InventoryAdjustment;
use App\Models\User;
use App\Services\Approval\ApprovalTransactionService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Throwable;

class ViewInventoryAdjustment extends ViewRecord
{
    protected static string $resource = InventoryAdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Approve')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Approve Inventory Adjustment')
                ->modalDescription(
                    'Are you sure you want to approve this Inventory Adjustment?'
                )
                ->modalSubmitActionLabel('Confirm Approval')
                ->visible(fn (): bool => $this->canCurrentUserApprove())
                ->action(function (): void {
                    $transaction = $this->getApprovalTransaction();
                    $user = auth()->user();

                    if (
                        ! $transaction
                        || ! $user instanceof User
                        || ! $this->record instanceof InventoryAdjustment
                        || ! $this->canCurrentUserApprove()
                    ) {
                        Notification::make()
                            ->danger()
                            ->title('Approval is no longer available.')
                            ->send();

                        return;
                    }

                    try {
                        app(ApprovalTransactionService::class)->approve(
                            $transaction,
                            $user,
                            'Approved from Inventory Adjustment UI.'
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Inventory Adjustment approved successfully.')
                            ->send();

                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->danger()
                            ->title('Unable to approve Inventory Adjustment.')
                            ->body('Please verify the document status and your approval authorization.')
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
                ->modalHeading('Reject Inventory Adjustment')
                ->modalDescription(
                    'Please provide the reason for rejecting this Inventory Adjustment.'
                )
                ->modalSubmitActionLabel('Confirm Rejection')
                ->visible(fn (): bool => $this->canCurrentUserApprove())
                ->action(function (array $data): void {
                    $transaction = $this->getApprovalTransaction();
                    $user = auth()->user();

                    if (
                        ! $transaction
                        || ! $user instanceof User
                        || ! $this->record instanceof InventoryAdjustment
                        || ! $this->canCurrentUserApprove()
                    ) {
                        Notification::make()
                            ->danger()
                            ->title('Rejection is no longer available.')
                            ->send();

                        return;
                    }

                    try {
                        app(ApprovalTransactionService::class)->reject(
                            $transaction,
                            $user,
                            trim($data['remarks'])
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Inventory Adjustment rejected successfully.')
                            ->send();

                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->danger()
                            ->title('Unable to reject Inventory Adjustment.')
                            ->body('Please verify the document status and your approval authorization.')
                            ->send();
                    }
                }),
        ];
    }

    protected function canCurrentUserApprove(): bool
    {
        if (
            ! $this->record instanceof InventoryAdjustment
            || ! $this->record->isPendingApproval()
        ) {
            return false;
        }

        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        // Maker-Checker: maker cannot approve or reject their own document.
        if ((int) $this->record->created_by === (int) $user->getKey()) {
            return false;
        }

        $transaction = $this->getApprovalTransaction();

        if (! $transaction) {
            return false;
        }

        return app(ApprovalTransactionService::class)
            ->canApprove($transaction, $user);
    }

    protected function getApprovalTransaction(): ?ApprovalTransaction
    {
        if (! $this->record instanceof InventoryAdjustment) {
            return null;
        }

        return ApprovalTransaction::query()
            ->where('document_type', 'INVENTORY_ADJUSTMENT')
            ->where('document_id', $this->record->getKey())
            ->where('status', 'PENDING')
            ->latest('id')
            ->first();
    }
}
