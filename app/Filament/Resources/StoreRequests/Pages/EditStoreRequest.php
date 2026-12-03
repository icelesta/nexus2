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
            Action::make('submit')
                ->label('Submit')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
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