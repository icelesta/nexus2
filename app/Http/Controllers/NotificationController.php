<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mark one notification as read
     * and redirect to its document URL.
     */

    public function open(
        Request $request,
        string $notification
    ): RedirectResponse {

        $user = $request->user();

        $model = $user
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        // Mark as read
        if (! $model->read_at) {
            $model->markAsRead();
        }

        // Resolve stored URL
        $url = $model->data['url'] ?? null;

        // Legacy notification fallback:
        // Resolve destination from document type and ID.
        if (
            ! is_string($url)
            || $url === ''
            || $url === '#'
            || ! str_starts_with($url, url('/'))
        ) {
            $documentType = $model->data['document_type'] ?? null;
            $documentId = $model->data['document_id'] ?? null;

            if (! is_numeric($documentId) || (int) $documentId < 1) {
                return redirect()
                    ->route('filament.admin.pages.dashboard');
            }

            $url = match ($documentType) {
                'MATERIAL_REQUISITION' => route(
                    'filament.admin.resources.purchase-requisitions.view',
                    ['record' => (int) $documentId],
                ),

                'PURCHASE_ORDER' => route(
                    'filament.admin.resources.purchase-order-resource.purchase-orders.view',
                    ['record' => (int) $documentId],
                ),

                'STORE_REQUEST' => route(
                    'filament.admin.resources.store-requests.view',
                    ['record' => (int) $documentId],
                ),

                default => null,
            };
        }

        if (! $url) {
            return redirect()
                ->route('filament.admin.pages.dashboard');
        }

        return redirect()->to($url);
    }


    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(
        Request $request
    ): RedirectResponse {

        $request
            ->user()
            ->unreadNotifications
            ->each(
                fn ($notification) =>
                    $notification->markAsRead()
            );

        return back();
    }
}