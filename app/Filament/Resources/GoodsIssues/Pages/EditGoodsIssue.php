<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Pages;

use App\Filament\Resources\GoodsIssues\GoodsIssueResource;
use App\Models\GoodsIssue;
use App\Services\Inventory\GoodsIssueService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditGoodsIssue extends EditRecord
{
    protected static string $resource = GoodsIssueResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var GoodsIssue $record */
        $record = $this->getRecord();

        $record->loadMissing([
            'items.storeRequestItem.item',
            'items.storeRequestItem.uom',
        ]);

        $data['items'] = $record->items
            ->map(function ($giItem): array {
                $srItem = $giItem->storeRequestItem;

                return [
                    'store_request_item_id' => $giItem->store_request_item_id,

                    'item_display' => sprintf(
                        '%s - %s',
                        $srItem?->item?->item_code ?? '-',
                        $srItem?->item?->item_name ?? '-',
                    ),

                    'uom_display' =>
                        $srItem?->uom?->uom_code
                        ?? $srItem?->uom?->uom_name
                        ?? '-',

                    'request_qty' => $srItem?->request_qty ?? 0,

                    'issued_qty' => $srItem?->issued_qty ?? 0,

                    'outstanding_qty' =>
                        $srItem?->outstanding_qty ?? 0,

                    'issue_qty' => $giItem->issue_qty,

                    'remarks' => $giItem->remarks,
                ];
            })
            ->values()
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        return app(GoodsIssueService::class)->update(
            (int) $record->id,
            array_values($data['items'] ?? []),
            (int) auth()->id(),
            $data['remarks'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', [
            'record' => $this->getRecord(),
        ]);
    }
}