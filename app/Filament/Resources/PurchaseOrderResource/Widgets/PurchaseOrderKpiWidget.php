<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrderResource\Widgets;

use App\Models\PurchaseOrder;
use Filament\Widgets\Widget;

class PurchaseOrderKpiWidget extends Widget
{
    protected string $view =
        'filament.resources.purchase-order.widgets.purchase-order-kpi-widget';

    protected int | string | array $columnSpan = 'full';

    public string $period = 'month';

    public function getStats(): array
    {
        $query = PurchaseOrder::query();

        // KPI period is independent from the table's global filters.
        if ($this->period === 'month') {
            $query->whereBetween('document_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ]);
        } elseif ($this->period === 'year') {
            $query->whereBetween('document_date', [
                now()->startOfYear()->toDateString(),
                now()->endOfYear()->toDateString(),
            ]);
        }

        return [
            'total' => (clone $query)->count(),

            'pending' => (clone $query)
                ->where(
                    'approval_status',
                    PurchaseOrder::APPROVAL_PENDING
                )
                ->count(),

            'waiting' => (clone $query)
                ->where(
                    'approval_status',
                    PurchaseOrder::APPROVAL_WAITING
                )
                ->count(),

            'rejected' => (clone $query)
                ->where(
                    'approval_status',
                    PurchaseOrder::APPROVAL_REJECTED
                )
                ->count(),
        ];
    }
}