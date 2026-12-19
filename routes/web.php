<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Filament\Resources\DirectMarkets\Pages\PrintDirectMarket;
use App\Filament\Resources\StoreRequests\Pages\PrintStoreRequest;

use App\Http\Controllers\NotificationController;

use App\Http\Controllers\Purchasing\PurchaseOrderPrintController;
use App\Http\Controllers\PurchaseRequisitionPdfController;

use App\Models\AssignmentMaterialRequisitionDocument;
use Illuminate\Support\Facades\Storage;
use Filament\Http\Middleware\Authenticate;

use App\Http\Controllers\Inventory\GoodsIssueQrController;
use App\Http\Controllers\Inventory\StoreRequestPrintController;
use App\Http\Controllers\StoreRequestVerificationController;

use App\Http\Controllers\Purchasing\PurchaseTrackingMonitorController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Nexus ERP 2.0
|
| Purchasing Module
|
*/


/*
|--------------------------------------------------------------------------
| Home
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    return view('welcome');

});


/*
|--------------------------------------------------------------------------
| Purchase Order Document Engine
|--------------------------------------------------------------------------
|
| Preview
| Browser Print
| Export PDF
|
*/


Route::middleware([
    'web',
    Authenticate::class,
])
    ->prefix('purchase-orders')

    ->name('purchase-orders.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Preview
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/{purchaseOrder}/preview',
            [PurchaseOrderPrintController::class, 'preview']
        )
            ->name('preview');


        /*
        |--------------------------------------------------------------------------
        | Browser Print
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/{purchaseOrder}/print',
            [PurchaseOrderPrintController::class, 'print']
        )
            ->name('print');


        /*
        |--------------------------------------------------------------------------
        | Export PDF
        |--------------------------------------------------------------------------
        |
        | Final route:
        |
        | /purchase-orders/{purchaseOrder}/print/pdf
        |
        | Route name:
        |
        | purchase-orders.export
        |
        */

        Route::get(
            '/{purchaseOrder}/print/pdf',
            [PurchaseOrderPrintController::class, 'export']
        )
            ->name('export');

    });

/*
|--------------------------------------------------------------------------
| Goods Issue QR Recipient Confirmation
|--------------------------------------------------------------------------
*/

// Public recipient access: no login required.
Route::prefix('goods-issue')
    ->name('goods-issues.')
    ->middleware('throttle:60,1')
    ->group(function () {
        Route::get(
            '/receive/{token}',
            [GoodsIssueQrController::class, 'receive'],
        )
            ->where('token', '[A-Za-z0-9]{64}')
            ->name('receive');

        Route::post(
            '/receive/{token}',
            [GoodsIssueQrController::class, 'confirm'],
        )
            ->where('token', '[A-Za-z0-9]{64}')
            ->middleware('throttle:10,1')
            ->name('receive.confirm');

        Route::get(
            '/receive/{token}/signature',
            [GoodsIssueQrController::class, 'signature'],
        )
            ->where('token', '[A-Za-z0-9]{64}')
            ->name('receive.signature');
    });

        // Internal Warehouse access: login required.
        Route::get(
            '/admin/goods-issues/{goodsIssue}/qr',
            [GoodsIssueQrController::class, 'showQr'],
        )
            ->middleware('auth')
            ->name('admin.goods-issues.qr');

        // Internal Store Request print signature access.
        Route::get(
            '/admin/store-requests/{storeRequest}/goods-issues/{goodsIssue}/signature',
            [StoreRequestPrintController::class, 'signature'],
        )
            ->middleware(['web', 'auth'])
            ->name('admin.store-requests.goods-issues.signature');

/*
|--------------------------------------------------------------------------
| Public Store Request Document Verification
|--------------------------------------------------------------------------
*/

Route::get(
    '/store-request/verify/{uuid}',
    [StoreRequestVerificationController::class, 'show']
)
    ->whereUuid('uuid')
    ->middleware(['signed', 'throttle:60,1'])
    ->name('store-requests.verify');

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Open Notification
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/notifications/{notification}/open',
            [NotificationController::class, 'open']
        )
            ->name('notifications.open');


        /*
        |--------------------------------------------------------------------------
        | Mark All Notifications As Read
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/notifications/read-all',
            [NotificationController::class, 'markAllAsRead']
        )
            ->name('notifications.read-all');

    });


    /*
    |--------------------------------------------------------------------------
    | Purchase Requisition PDF
    |--------------------------------------------------------------------------
    |
    | MR Preview:
    |
    | /admin/purchase-requisitions/{record}/print
    |
    | PDF:
    |
    | /admin/purchase-requisitions/{record}/print/pdf
    |
    */

    Route::get(
        '/admin/purchase-requisitions/{record}/print/pdf',
        PurchaseRequisitionPdfController::class
    )
        ->middleware('auth')
        ->name('purchase-requisitions.print.pdf');


    Route::get(
        '/purchasing/amr/documents/{document}/download',
        function (
            AssignmentMaterialRequisitionDocument $document
        ) {

            abort_unless(
                Storage::disk('public')->exists(
                    $document->file_path
                ),
                404
            );

            return Storage::disk('public')->download(
                $document->file_path,
                $document->file_name
            );
        }
    )
        ->middleware(['web', 'auth'])
        ->name('purchasing.amr.documents.download');


    Route::get(
        '/admin/direct-markets/{record}/print/pdf',
        function (int|string $record) {

            $page = app(PrintDirectMarket::class);

            $page->mount($record);

            return $page->exportPdf();
        }
    )
        ->name('direct-markets.print.pdf')
        ->middleware(['web', 'auth']);

    /*
    |--------------------------------------------------------------------------
    | Store Request PDF
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admin/store-requests/{record}/print/pdf',
        function (int|string $record) {

            $page = app(PrintStoreRequest::class);

            $page->mount($record);

            return $page->exportPdf();
        }
    )
        ->middleware(['web', 'auth'])
        ->name('admin.store-requests.print.pdf');

    /*
    |--------------------------------------------------------------------------
    | Purchasing Control - Purchase Tracking Monitor
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth'])
        ->prefix('admin/purchasing-control/purchase-tracking/monitor')
        ->name('purchase-tracking.monitor.')
        ->group(function () {

            Route::get(
                '/',
                [PurchaseTrackingMonitorController::class, 'index']
            )->name('index');

            Route::get(
                '/data',
                [PurchaseTrackingMonitorController::class, 'data']
            )->name('data');

        });        