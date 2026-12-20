<?php

declare(strict_types=1);

namespace App\Filament\Resources\InventoryAdjustments\Pages;

use App\Filament\Resources\InventoryAdjustments\InventoryAdjustmentResource;
use App\Filament\Support\Concerns\HasGlobalTransactionFilters;
use App\Models\InventoryAdjustment;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInventoryAdjustments extends ListRecords
{
    use HasGlobalTransactionFilters;

    protected static string $resource =
        InventoryAdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Inventory Adjustment')
                ->icon('heroicon-o-plus'),
        ];
    }

    public function getTitle(): string
    {
        return 'Inventory Adjustment';
    }

    public function getHeading(): string
    {
        return 'Inventory Adjustment';
    }

    public function getSubheading(): ?string
    {
        return 'Manage stock increases, decreases, approval authorization, and inventory adjustment records.';
    }

    public function getBreadcrumb(): string
    {
        return 'Inventory Adjustment';
    }

    public function getGlobalTransactionStatusOptions(): array
    {
        return [
            InventoryAdjustment::STATUS_DRAFT =>
                InventoryAdjustment::STATUS_DRAFT,

            InventoryAdjustment::STATUS_PENDING_APPROVAL =>
                InventoryAdjustment::STATUS_PENDING_APPROVAL,

            InventoryAdjustment::STATUS_APPROVED =>
                InventoryAdjustment::STATUS_APPROVED,

            InventoryAdjustment::STATUS_REJECTED =>
                InventoryAdjustment::STATUS_REJECTED,

            InventoryAdjustment::STATUS_POSTED =>
                InventoryAdjustment::STATUS_POSTED,

            InventoryAdjustment::STATUS_CANCELLED =>
                InventoryAdjustment::STATUS_CANCELLED,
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
        $user = auth()->user();

        if (! $user || $user->global_filter_all_departments) {
            return null;
        }

        return $user->department_id
            ? (int) $user->department_id
            : null;
    }
}