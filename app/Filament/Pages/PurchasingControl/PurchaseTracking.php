<?php

declare(strict_types=1);

namespace App\Filament\Pages\PurchasingControl;

use App\Services\Purchasing\PurchaseTrackingService;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class PurchaseTracking extends Page
{
    protected static ?string $navigationLabel = 'Purchase Tracking';

    protected static string|UnitEnum|null $navigationGroup = 'Purchasing Control';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'purchasing-control/purchase-tracking';

    protected static ?string $title = 'Purchase Tracking';

    protected string $view = 'filament.pages.purchasing-control.purchase-tracking';

    public array $trackingItems = [];

    public array $summary = [];

    public int $perPage = 10;

    public int $currentPage = 1;

    public int $totalPages = 1;

    public function mount(PurchaseTrackingService $service): void
    {
        $this->refreshTrackingData($service);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('View:PurchaseTracking') === true;
    }

    public function getMaxContentWidth(): ?string
    {
        return null;
    }

    public function refreshTrackingData(
        ?PurchaseTrackingService $service = null
    ): void {
        $service ??= app(PurchaseTrackingService::class);

        $this->trackingItems = $service
            ->getTrackingItems()
            ->all();

        $this->summary = $service->getSummary();

        $this->updatePagination();
    }

    public function updatedPerPage($value): void
    {
        $allowed = [10, 25, 50, 100];

        $this->perPage = in_array((int) $value, $allowed, true)
            ? (int) $value
            : 10;

        $this->currentPage = 1;

        $this->updatePagination();
    }

    public function goToPage(int $page): void
    {
        $this->currentPage = max(
            1,
            min($page, $this->totalPages)
        );
    }

    public function previousPage(): void
    {
        $this->goToPage($this->currentPage - 1);
    }

    public function nextPage(): void
    {
        $this->goToPage($this->currentPage + 1);
    }

    protected function updatePagination(): void
    {
        $this->totalPages = max(
            1,
            (int) ceil(count($this->trackingItems) / $this->perPage)
        );

        if ($this->currentPage > $this->totalPages) {
            $this->currentPage = $this->totalPages;
        }
    }
}