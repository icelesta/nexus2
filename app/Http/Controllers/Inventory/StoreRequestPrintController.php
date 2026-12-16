<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\GoodsIssue;
use App\Models\StoreRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class StoreRequestPrintController extends Controller
{
    /**
     * Stream a verified Goods Issue recipient signature
     * for an authorized Store Request print document.
     */
    public function signature(
        StoreRequest $storeRequest,
        GoodsIssue $goodsIssue,
    ) {
        Gate::authorize('view', $storeRequest);

        abort_unless(
            (int) $goodsIssue->store_request_id
                === (int) $storeRequest->getKey(),
            404,
        );

        abort_unless(
            $goodsIssue->status === GoodsIssue::STATUS_COMPLETED,
            404,
        );

        $path = $goodsIssue->recipient_signature_path;

        abort_unless(
            filled($path)
            && Storage::disk('local')->exists($path),
            404,
        );

        $binary = Storage::disk('local')->get($path);

        abort_unless(
            filled($goodsIssue->recipient_signature_sha256)
            && hash_equals(
                (string) $goodsIssue->recipient_signature_sha256,
                hash('sha256', $binary),
            ),
            404,
        );

        return response($binary, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' =>
                'inline; filename="receipt-signature.png"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}