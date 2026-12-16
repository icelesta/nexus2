<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\GoodsIssue;
use App\Services\Inventory\GoodsIssueAccessService;
use App\Services\Inventory\GoodsIssueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class GoodsIssueQrController extends Controller
{
    /**
     * Internal Warehouse page to display the generated QR.
     */
    public function showQr(
        GoodsIssue $goodsIssue,
    ): View {
        
        abort_unless(
            auth()->user()?->can('view', $goodsIssue),
            403,
        );


        abort_unless(
            in_array($goodsIssue->status, [
                GoodsIssue::STATUS_AWAITING_RECEIPT,
                GoodsIssue::STATUS_COMPLETED,
                GoodsIssue::STATUS_CANCELLED,
            ], true)
            && filled($goodsIssue->qr_code_path)
            && filled($goodsIssue->qr_token_hash),
            404,
        );


        abort_unless(
            app(GoodsIssueAccessService::class)
                ->canAccessGoodsIssue(
                    $goodsIssue,
                    auth()->user(),
                    operationalLocation: true,
                ),
            403,
        );

        abort_unless(
            filled($goodsIssue->qr_code_path)
            && Storage::disk('local')->exists(
                $goodsIssue->qr_code_path,
            ),
            404,
        );

        $qrSvg = Storage::disk('local')->get(
            $goodsIssue->qr_code_path,
        );

        return view('filament.goods-issues.qr', [
            'goodsIssue' => $goodsIssue->load([
                'warehouse',
                'items.item',
                'items.uom',
            ]),
            'qrSvg' => $qrSvg,
        ]);
    }

    /**
     * Public recipient page. No login required.
     */
    public function receive(
        string $token,
    ): \Illuminate\Http\Response {
        abort_unless(
            preg_match('/^[A-Za-z0-9]{64}$/D', $token),
            404,
        );

        $goodsIssue = GoodsIssue::query()
            ->where(
                'qr_token_hash',
                hash('sha256', $token),
            )
            ->with([
                'warehouse',
                'items.item',
                'items.uom',
            ])
            ->firstOrFail();

        return response()
            ->view('inventory.goods-issues.receive', [
                'goodsIssue' => $goodsIssue,
                'token' => $token,
            ])
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'Referrer-Policy' => 'no-referrer',
                'X-Content-Type-Options' => 'nosniff',
            ]);
    }

    /**
     * Accept recipient confirmation and post inventory.
     */
    public function confirm(
        Request $request,
        string $token,
        GoodsIssueService $service,
    ): RedirectResponse {
        $data = $request->validate([
            'recipient_name' => [
                'required',
                'string',
                'max:255',
            ],
            'recipient_identifier' => [
                'required',
                'string',
                'max:100',
            ],
            'signature' => [
                'required',
                'string',
                'max:3000000',
            ],
            'acceptance' => [
                'accepted',
            ],
        ]);

        try {
            $service->confirmReceiptByQr(
                $token,
                $data['recipient_name'],
                $data['recipient_identifier'],
                $data['signature'],
            );

            } catch (RuntimeException $exception) {
                report($exception);

                return redirect()
                    ->route('goods-issues.receive', [
                        'token' => $token,
                    ])
                    ->with(
                        'receipt_error',
                        'Receipt confirmation could not be completed. Please contact the Warehouse team.',
                    );
            }

        return redirect()
            ->route('goods-issues.receive', [
                'token' => $token,
            ])
            ->with(
                'receipt_success',
                'Goods Issue receipt confirmed successfully.',
            );
    }

    /**
     * Stream the private signature as receipt evidence.
     */
    public function signature(
        string $token,
    ) {
        abort_unless(
            preg_match('/^[A-Za-z0-9]{64}$/D', $token),
            404,
        );

        $goodsIssue = GoodsIssue::query()
            ->where(
                'qr_token_hash',
                hash('sha256', $token),
            )
            ->where('status', GoodsIssue::STATUS_COMPLETED)
            ->firstOrFail();

        $path = $goodsIssue->recipient_signature_path;

        abort_unless(
            filled($path)
            && Storage::disk('local')->exists($path),
            404,
        );

        $binary = Storage::disk('local')->get($path);

        abort_unless(
            hash_equals(
                (string) $goodsIssue->recipient_signature_sha256,
                hash('sha256', $binary),
            ),
            404,
        );

        return response($binary, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="receipt-signature.png"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}