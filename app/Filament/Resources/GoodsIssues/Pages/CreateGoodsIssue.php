<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Pages;

use App\Filament\Resources\GoodsIssues\GoodsIssueResource;
use App\Services\Inventory\GoodsIssueService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class CreateGoodsIssue extends CreateRecord
{
    protected static string $resource =
        GoodsIssueResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        Log::error('GI CREATE PAYLOAD AUDIT', [
            'store_request_id' => $data['store_request_id'] ?? null,
            'items' => array_map(
                fn ($row) => [
                    'keys' => array_keys($row),
                    'store_request_item_id' =>
                        $row['store_request_item_id'] ?? null,
                    'issue_qty' => $row['issue_qty'] ?? null,
                ],
                array_values($data['items'] ?? [])
            ),
        ]);
        
        return app(GoodsIssueService::class)
            ->createFromStoreRequest(
                (int) $data['store_request_id'],
                array_values($data['items'] ?? []),
                (int) auth()->id(),
                $data['remarks'] ?? null,
            );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}