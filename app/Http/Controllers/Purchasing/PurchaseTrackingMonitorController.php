<?php

declare(strict_types=1);

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Services\Purchasing\PurchaseTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseTrackingMonitorController extends Controller
{
    private function authorizeMonitor(Request $request): void
    {
        abort_unless(
            $request->user()?->can('View:PurchaseTracking') === true,
            403
        );
    }

    public function index(
        Request $request,
        PurchaseTrackingService $service
    ): View {
        $this->authorizeMonitor($request);

        return view(
            'filament.pages.purchasing-control.purchase-tracking-monitor',
            [
                'trackingItems' => $service->getTrackingItems()->all(),
                'summary' => $service->getSummary(),
            ]
        );
    }

    public function data(
        Request $request,
        PurchaseTrackingService $service
    ): JsonResponse {
        $this->authorizeMonitor($request);

        return response()->json([
            'items' => $service->getTrackingItems()->all(),
            'summary' => $service->getSummary(),
            'monitoring_date' => now()->format('d M Y'),
            'monitoring_time' => now()->format('H:i:s'),
        ]);
    }
}