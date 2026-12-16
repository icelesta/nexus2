<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Pages;

use App\Filament\Resources\StoreRequests\StoreRequestResource;
use App\Models\StoreRequest;
use App\Services\Inventory\StoreRequestService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditStoreRequest extends EditRecord
{
    protected static string $resource = StoreRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Changes')
                ->icon('heroicon-o-check')
                ->color('warning')
                ->authorize('update')
                ->visible(
                    fn (): bool =>
                        $this->record->status === StoreRequest::STATUS_DRAFT
                )
                ->action(fn () => $this->save()),

            Action::make('cancel')
                ->label('Cancel')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                ->url(
                    static::getResource()::getUrl('index')
                ),

            Action::make('submit')
                ->label('Submit')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->visible(
                    fn (): bool =>
                        $this->record->status === StoreRequest::STATUS_DRAFT
                )
                ->authorize('submit')
                ->action(function (): void {
                    $data = $this->form->getState();

                    $service = app(StoreRequestService::class);

                    // Save the latest header and item changes first.
                    $service->update(
                        (int) $this->record->getKey(),
                        $data,
                    );

                    // Submit only after the update succeeds.
                    $service->submit(
                        (int) $this->record->getKey(),
                    );

                    $this->record->refresh();

                    Notification::make()
                        ->success()
                        ->title('Store Request submitted successfully.')
                        ->send();

                    $this->redirect(
                        static::getResource()::getUrl('index')
                    );
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(
        array $data,
    ): array {
        $data['items'] = $this->record
            ->items()
            ->orderBy('id')
            ->get()
            ->map(
                fn ($item): array => [
                    'id' => $item->id,
                    'item_id' => $item->item_id,
                    'uom_id' => $item->uom_id,
                    'available_stock' => app(
                        \App\Services\Inventory\StoreRequestItemService::class
                    )->getAvailableStock(
                        (int) $item->item_id,
                        (int) $this->record->warehouse_id,
                    ),
                    'request_qty' => $item->request_qty,

                    // Original values for calculation and database persistence.
                    'average_price_snapshot' => $item->average_price_snapshot,
                    'total_amount' => $item->total_amount,

                    // Display values using Indonesian number format.
                    'average_price_display' => $item->average_price_snapshot !== null
                        ? number_format((float) $item->average_price_snapshot, 2, ',', '.')
                        : null,

                    'total_amount_display' => $item->total_amount !== null
                        ? number_format((float) $item->total_amount, 2, ',', '.')
                        : null,

                    'average_price_reselected' => false,
                    'allocation_journal_coa_id' => $item->allocation_journal_coa_id,
                    'allocation_journal_is_default' => (bool) $item->allocation_journal_is_default,
                    'remarks' => $item->remarks,
                ]
            )
            ->values()
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        return app(StoreRequestService::class)->update(
            (int) $record->getKey(),
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [];
    }
}