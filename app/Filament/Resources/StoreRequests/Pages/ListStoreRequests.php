<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Pages;

use App\Filament\Resources\StoreRequests\StoreRequestResource;
use App\Filament\Support\Concerns\HasGlobalTransactionFilters;
use App\Models\StoreRequest;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStoreRequests extends ListRecords
{
    use HasGlobalTransactionFilters;

    protected static string $resource = StoreRequestResource::class;

    public function getGlobalTransactionStatusOptions(): array
    {
        return [
            StoreRequest::STATUS_DRAFT =>
                StoreRequest::STATUS_DRAFT,

            StoreRequest::STATUS_WAITING_APPROVAL =>
                StoreRequest::STATUS_WAITING_APPROVAL,

            'APPROVAL 1/2' => 'APPROVAL 1/2',

            'APPROVAL 2/2' => 'APPROVAL 2/2',

            StoreRequest::STATUS_APPROVED =>
                StoreRequest::STATUS_APPROVED,

            StoreRequest::STATUS_PARTIALLY_ISSUED =>
                StoreRequest::STATUS_PARTIALLY_ISSUED,

            StoreRequest::STATUS_COMPLETED =>
                StoreRequest::STATUS_COMPLETED,

            StoreRequest::STATUS_REJECTED =>
                StoreRequest::STATUS_REJECTED,

            StoreRequest::STATUS_CANCELLED =>
                StoreRequest::STATUS_CANCELLED,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Create Store Request')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function mount(): void
    {
        parent::mount();

        $this->globalDepartmentFilter =
            $this->getDefaultGlobalDepartmentFilter();
    }

    protected function getDefaultGlobalDepartmentFilter(): ?int
    {
        return null;
    }
}
