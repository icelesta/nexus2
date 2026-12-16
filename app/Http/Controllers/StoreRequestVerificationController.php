<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\GoodsIssue;
use App\Models\StoreRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StoreRequestVerificationController extends Controller
{
    /**
     * Public, signed Store Request QR destination.
     *
     * This page is read-only. It displays every Goods Issue linked to the
     * verified Store Request and never exposes the GI recipient-confirmation
     * form or token.
     */
    public function show(string $uuid): Response
    {
        $record = StoreRequest::query()
            ->with(['company', 'department', 'warehouse'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $goodsIssues = GoodsIssue::query()
            ->where('store_request_id', $record->getKey())
            ->with([
                'warehouse',
                'items.item',
                'items.uom',
            ])
            ->orderBy('gi_date')
            ->orderBy('id')
            ->get();

        foreach ($goodsIssues as $goodsIssue) {
            $signatureDataUri = null;

            if (
                $goodsIssue->status === GoodsIssue::STATUS_COMPLETED
                && filled($goodsIssue->recipient_signature_path)
                && filled($goodsIssue->recipient_signature_sha256)
                && Storage::disk('local')->exists(
                    $goodsIssue->recipient_signature_path
                )
            ) {
                $signatureBinary = Storage::disk('local')->get(
                    $goodsIssue->recipient_signature_path
                );

                if (hash_equals(
                    (string) $goodsIssue->recipient_signature_sha256,
                    hash('sha256', $signatureBinary)
                )) {
                    $signatureDataUri = 'data:image/png;base64,'
                        . base64_encode($signatureBinary);
                }
            }

            // View-only attribute; no database column is written.
            $goodsIssue->setAttribute(
                'verification_signature_data_uri',
                $signatureDataUri
            );
        }

        return response()
            ->view('store-requests.verify', [
                'record' => $record,
                'goodsIssues' => $goodsIssues,
            ])
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'Referrer-Policy' => 'no-referrer',
                'X-Content-Type-Options' => 'nosniff',
            ]);
    }
}