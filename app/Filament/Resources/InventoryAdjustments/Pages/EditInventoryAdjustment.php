<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryAdjustments\Pages;

use App\Filament\Resources\InventoryAdjustments\InventoryAdjustmentResource;
use App\Models\InventoryAdjustment;
use App\Services\Inventory\InventoryAdjustmentService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditInventoryAdjustment extends EditRecord
{
    protected static string $resource = InventoryAdjustmentResource::class;

    /**
     * Authorize access to the Edit page.
     *
     * Only DRAFT Inventory Adjustments can be edited.
     */
    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        abort_unless(
            $this->record instanceof InventoryAdjustment
                && $this->record->canEdit()
                && auth()->user()?->can('update', $this->record),
            403,
            'Only DRAFT Inventory Adjustments can be edited.'
        );
    }

    /**
     * Header actions.
     */
    protected function getHeaderActions(): array
    {
        return [
            // Save changes and remain on the Edit page.
            Action::make('save')
                ->label('Save Changes')
                ->icon('heroicon-o-check')
                ->color('warning')
                ->authorize('update')
                ->visible(
                    fn (): bool =>
                        $this->record->status === InventoryAdjustment::STATUS_DRAFT
                )
                ->action(
                    fn () => $this->save(shouldRedirect: false)
                ),

            // Save changes and return to Inventory Adjustment List.
            Action::make('saveAndClose')
                ->label('Save & Close')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->authorize('update')
                ->visible(
                    fn (): bool =>
                        $this->record->status === InventoryAdjustment::STATUS_DRAFT
                )
                ->action(
                    fn () => $this->save()
                ),

            // Save current changes, submit through the existing service,
            // and return to Inventory Adjustment List.
            Action::make('submitForApproval')
                ->label('Submit For Approval')
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->authorize('submit')
                ->visible(
                    fn (): bool =>
                        $this->record->status === InventoryAdjustment::STATUS_DRAFT
                )
                ->requiresConfirmation()
                ->modalHeading('Submit Inventory Adjustment for Approval')
                ->modalDescription(
                    'Are you sure you want to submit this Inventory Adjustment for approval?'
                )
                ->modalSubmitActionLabel('Yes, Submit')
                ->action(function (): void {
                    // Validate and save the current form first.
                    $this->save(shouldRedirect: false);

                    // Submit through the existing business service.
                    app(InventoryAdjustmentService::class)->submit(
                        (int) $this->record->getKey()
                    );

                    // Return to the Inventory Adjustment List.
                    $this->redirect(
                        static::getResource()::getUrl('index')
                    );
                }),

            // Return to List without saving.
            Action::make('cancel')
                ->label('Cancel')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                ->url(
                    static::getResource()::getUrl('index')
                ),
        ];
    }

    /**
     * Populate the Edit form.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['adjustment_type'] = $this->record->adjustment_type;

        $data['items'] = $this->record
            ->items()
            ->orderBy('id')
            ->get()
            ->map(fn ($item): array => [
                'id' => $item->id,
                'item_id' => $item->item_id,
                'uom_id' => $item->uom_id,
                'adjustment_type' => $item->adjustment_type,
                'allocation_journal_coa_id' => $item->allocation_journal_coa_id,
                'quantity' => $item->quantity,
                'valuation_method' => $item->valuation_method,
                'unit_cost' => $item->unit_cost,
                'remarks' => $item->remarks,
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * Update through InventoryAdjustmentService.
     */
    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        return app(InventoryAdjustmentService::class)->update(
            (int) $record->getKey(),
            $data,
        );
    }

    /**
     * Default redirect after saving.
     */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /**
     * Hide default bottom form actions.
     */
    protected function getFormActions(): array
    {
        return [];
    }
}