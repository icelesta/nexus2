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
                        $this->record->status === InventoryAdjustment::STATUS_DRAFT
                )
                ->action(fn () => $this->save()),

            Action::make('cancel')
                ->label('Cancel')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                ->url(
                    static::getResource()::getUrl('index')
                ),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record
            ->items()
            ->orderBy('id')
            ->get()
            ->map(fn ($item): array => [
                'id' => $item->id,
                'item_id' => $item->item_id,
                'uom_id' => $item->uom_id,
                'adjustment_type' => $item->adjustment_type,
                'quantity' => $item->quantity,
                'valuation_method' => $item->valuation_method,
                'unit_cost' => $item->unit_cost,
                'remarks' => $item->remarks,
            ])
            ->values()
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        return app(InventoryAdjustmentService::class)->update(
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