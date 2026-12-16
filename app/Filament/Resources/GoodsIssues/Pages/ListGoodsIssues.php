<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Pages;

use App\Filament\Resources\GoodsIssues\GoodsIssueResource;
use App\Filament\Support\Concerns\HasGlobalTransactionFilters;
use App\Models\Branch;
use App\Models\GoodsIssue;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\CreateAction;

class ListGoodsIssues extends ListRecords
{
    use HasGlobalTransactionFilters;

    protected static string $resource =
        GoodsIssueResource::class;

    public function getGlobalTransactionStatusOptions(): array
    {
        return [
            GoodsIssue::STATUS_DRAFT =>
                GoodsIssue::STATUS_DRAFT,

            GoodsIssue::STATUS_COMPLETED =>
                GoodsIssue::STATUS_COMPLETED,

            GoodsIssue::STATUS_CANCELLED =>
                GoodsIssue::STATUS_CANCELLED,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make('createGoodsIssue')
                ->label('Create Goods Issue')
                ->icon('heroicon-o-plus')
                ->url(
                    fn (): string =>
                        GoodsIssueResource::getUrl('create')
                )
                ->visible(
                    fn (): bool =>
                        auth()->user()?->isSuperAdmin()
                        || auth()->user()?->can('Create:GoodsIssue')
                ),
        ];
    }

    public function mount(): void
    {
        parent::mount();

        $this->initializeGlobalTransactionFilters();
    }

    protected function getDefaultGlobalDepartmentFilter(): ?int
    {
        return null;
    }

    public function getGlobalBranchOptionsProperty(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        $query = Branch::query()
            ->orderBy('branch_name');

        if (! $user->isSuperAdmin()) {
            if (! $user->branch_id) {
                return [];
            }

            $query->whereKey($user->branch_id);
        }

        return $query
            ->pluck('branch_name', 'id')
            ->all();
    }
}