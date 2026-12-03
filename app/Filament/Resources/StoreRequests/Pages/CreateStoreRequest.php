<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Pages;

use App\Filament\Resources\StoreRequests\StoreRequestResource;
use App\Services\Inventory\StoreRequestService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStoreRequest extends CreateRecord
{
    protected static string $resource = StoreRequestResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(StoreRequestService::class)->create($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}