@php

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use App\Support\Barcode\QrGenerator;

/*
|--------------------------------------------------------------------------
| PDF MODE
|--------------------------------------------------------------------------
*/

$pdfMode = $pdfMode ?? false;

$record = $record ?? ($this->record ?? null);

abort_unless($record, 404);

/*
|--------------------------------------------------------------------------
| DATA SOURCES
|--------------------------------------------------------------------------
*/

$approvalTransaction = $approvalTransaction ?? null;

$goodsIssues = $goodsIssues ?? collect();

$isApproved = $isApproved
    ?? in_array($record->status, [
        \App\Models\StoreRequest::STATUS_APPROVED,
        \App\Models\StoreRequest::STATUS_PARTIALLY_ISSUED,
        \App\Models\StoreRequest::STATUS_COMPLETED,
    ], true);

/*
|--------------------------------------------------------------------------
| DOCUMENT INFORMATION
|--------------------------------------------------------------------------
*/

$documentNumber = $documentNumber ?? $record->sr_no ?? '-';

$documentDate = $documentDate
    ?? ($record->sr_date?->format('d M Y') ?? '-');

$documentStatus = $documentStatus
    ?? strtoupper((string) ($record->status ?? '-'));

$printedAt = now()->format('d M Y H:i:s');

$verificationUrl = URL::signedRoute('store-requests.verify', [
    'uuid' => $record->uuid,
]);

$verificationQrSvg = QrGenerator::svg(
    $verificationUrl,
    $pdfMode ? 120 : 100,
    1
)->toHtml();

$verificationQr = $pdfMode
    ? 'data:image/svg+xml;base64,' . base64_encode($verificationQrSvg)
    : $verificationQrSvg;

/*
|--------------------------------------------------------------------------
| COMPANY INFORMATION
|--------------------------------------------------------------------------
*/

$company = [
    'name' => 'PT BESMINDO MATERI SEWATAMA',
    'tagline' => 'Oilfield Equipment Sales & Rental, Drilling & Work Over Rig Services',
    'service' => 'Light Vehicle & Logistics Yard Duri',
];

/*
|--------------------------------------------------------------------------
| REQUEST INFORMATION
|--------------------------------------------------------------------------
*/

$requester = $record->requester?->name ?? '-';
$department = $record->department?->department_name ?? '-';
$warehouse = $record->warehouse?->warehouse_name ?? '-';

$requiredDate = $record->required_date
    ? $record->required_date->format('d M Y')
    : '-';

$priority = $record->priority
    ? ucfirst(strtolower((string) $record->priority))
    : '-';

$purpose = $record->purpose ?: '-';

/*
|--------------------------------------------------------------------------
| LOGO
|--------------------------------------------------------------------------
*/

$logoPath = public_path('images/company/icon.png');

$logoSrc = asset('images/company/icon.png');

if ($pdfMode && is_file($logoPath)) {
    $logoSrc = 'data:image/png;base64,' . base64_encode(
        file_get_contents($logoPath)
    );
}

/*
|--------------------------------------------------------------------------
| SIGNATURE HELPER
|--------------------------------------------------------------------------
*/

$signatureSource = function ($goodsIssue) use ($pdfMode) {

    $path = $goodsIssue->recipient_signature_path;

    if (
        $goodsIssue->status !== \App\Models\GoodsIssue::STATUS_COMPLETED
        || ! filled($path)
        || ! filled($goodsIssue->recipient_signature_sha256)
        || ! Storage::disk('local')->exists($path)
    ) {
        return null;
    }

    if (! $pdfMode) {
        return route(
            'admin.store-requests.goods-issues.signature',
            [
                'storeRequest' => $goodsIssue->store_request_id,
                'goodsIssue' => $goodsIssue->getKey(),
            ]
        );
    }

    $binary = Storage::disk('local')->get($path);

    if (! hash_equals(
        (string) $goodsIssue->recipient_signature_sha256,
        hash('sha256', $binary)
    )) {
        return null;
    }

    return 'data:image/png;base64,' . base64_encode($binary);
};

/*
 * Embed Poppins for browser preview.
 * Use the same font files as the PDF template.
 */
$poppinsFontFiles = [
    400 => 'Poppins-Regular.ttf',
    500 => 'Poppins-Medium.ttf',
    600 => 'Poppins-SemiBold.ttf',
    700 => 'Poppins-Bold.ttf',
];

$poppinsFonts = [];

// Poppins is loaded only for the browser preview. DomPDF is deliberately
// kept on its built-in DejaVu Sans font to avoid Base64 @font-face parsing
// and missing Adobe Font Metrics cache files on Windows.
if (! $pdfMode) {
    foreach ($poppinsFontFiles as $weight => $fontFile) {
        $fontPath = public_path('build/assets/' . $fontFile);

        if (! is_file($fontPath)) {
            $fontPath = resource_path('fonts/' . $fontFile);
        }

        $poppinsFonts[$weight] = is_file($fontPath)
            ? 'data:font/truetype;base64,' . base64_encode(file_get_contents($fontPath))
            : null;
    }
}

@endphp

<div
    class="sr-print-wrapper"
    style="{{ $pdfMode ? 'width:100%;margin:0;padding:0;' : '' }}"
>

    {{-- TOOLBAR --}}

    @if (! $pdfMode)

        <div class="sr-toolbar">

            <div>
                <div class="toolbar-label">STORE REQUEST DOCUMENT</div>
                <div class="toolbar-number">{{ $documentNumber }}</div>
            </div>

            <div class="toolbar-actions">

                <a href="{{ \App\Filament\Resources\StoreRequests\StoreRequestResource::getUrl('view', ['record' => $record]) }}"
                   class="toolbar-button">
                    Back
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="toolbar-button">
                    Print
                </button>

                <a href="{{ route('admin.store-requests.print.pdf', ['record' => $record->getKey()]) }}"
                   class="toolbar-button toolbar-primary">
                    Export PDF
                </a>

            </div>

        </div>

    @endif

    {{-- DOCUMENT --}}

    <div class="sr-document{{ $pdfMode ? ' sr-document-pdf' : '' }}">


        {{-- COMPANY HEADER --}}

        <div class="company-header-shell">
            <table class="company-header">
                <tr>
                    <td class="company-logo">
                        @if ($logoSrc)
                            <img src="{{ $logoSrc }}" alt="Company Logo">
                        @endif
                    </td>

                    <td class="company-divider-cell">
                        <div class="company-divider"></div>
                    </td>

                    <td class="company-information">
                        <div class="company-name">
                            {{ $company['name'] }}
                        </div>

                        <div class="company-tagline">
                            {{ $company['tagline'] }}
                        </div>

                        <div class="company-service">
                            {{ $company['service'] }}
                        </div>

                        <div class="company-contact">
                            <span>Jl. POJ Kalimalang.Kp. Pekopen RT 04/01 No.12.Tambun.Bekasi 17510 - Indoensia</span>
                        </div>
                    </td>

                    <td class="document-heading">
                        <div class="document-title">
                            STORE REQUEST
                        </div>

                        <div class="document-meta">
                            <span class="meta-label">Number</span>
                            <span class="meta-separator">:</span>
                            <strong>{{ $documentNumber }}</strong>
                        </div>

                        <div class="document-meta status-row">
                            <span class="meta-label">Status</span>
                            <span class="meta-separator">:</span>
                            <strong class="document-status">
                                {{ $documentStatus }}
                            </strong>
                        </div>
                    </td>
                </tr>
            </table>
        </div>


        {{-- A. REQUEST & ORGANIZATION INFORMATION --}}

        
        @if ($pdfMode)
            <table class="pdf-two-column-table pdf-information-table">
                <tr>
                    <td>
                        <div class="pdf-panel-heading">REQUEST INFORMATION</div>
                        <table class="pdf-detail-table">
                            <colgroup>
                                <col style="width: 32%;">
                                <col style="width: 4%;">
                                <col style="width: 64%;">
                            </colgroup>
                            <tr>
                                <th>Request Date</th>
                                <td>:</td>
                                <td>{{ $documentDate }}</td>
                            </tr>
                            <tr>
                                <th>Required Date</th>
                                <td>:</td>
                                <td>{{ $requiredDate }}</td>
                            </tr>
                            <tr>
                                <th>Requester</th>
                                <td>:</td>
                                <td>{{ $requester }}</td>
                            </tr>
                            <tr>
                                <th>Priority</th>
                                <td>:</td>
                                <td>{{ $priority }}</td>
                            </tr>
                        </table>
                    </td>
                    <td>
                        <div class="pdf-panel-heading">ORGANIZATION INFORMATION</div>
                        <table class="pdf-detail-table">
                            <colgroup>
                                <col style="width: 32%;">
                                <col style="width: 4%;">
                                <col style="width: 64%;">
                            </colgroup>
                            <tr>
                                <th>Branch</th>
                                <td>:</td>
                                <td>{{ $record->warehouse?->branch?->branch_name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Department</th>
                                <td>:</td>
                                <td>{{ $department }}</td>
                            </tr>
                            <tr>
                                <th>Warehouse</th>
                                <td>:</td>
                                <td>{{ $warehouse }}</td>
                            </tr>
                            <tr>
                                <th>Allocation Journal (COA)</th>
                                <td>:</td>
                                <td>
                                    {{ $record->allocationJournalCoa
                                        ? $record->allocationJournalCoa->account_code . ' - ' . $record->allocationJournalCoa->account_name
                                        : '-' }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

        @else
            <div class="information-panels">

                {{-- REQUEST INFORMATION --}}
                <section class="information-panel">
                    <div class="information-panel-heading">
                        <span class="panel-icon">▤</span>
                        <span>REQUEST INFORMATION</span>
                    </div>

                    <div class="information-panel-body">

                        <div class="information-row">
                            <span class="information-label">Request Date</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">{{ $documentDate }}</span>
                        </div>

                        <div class="information-row">
                            <span class="information-label">Required Date</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">{{ $requiredDate }}</span>
                        </div>

                        <div class="information-row">
                            <span class="information-label">Requester</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">{{ $requester }}</span>
                        </div>

                        <div class="information-row">
                            <span class="information-label">Priority</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">{{ $priority }}</span>
                        </div>

                    </div>
                </section>

                {{-- ORGANIZATION INFORMATION --}}
                <section class="information-panel">
                    <div class="information-panel-heading">
                        <span class="panel-icon">♧</span>
                        <span>ORGANIZATION INFORMATION</span>
                    </div>

                    <div class="information-panel-body">

                        <div class="information-row">
                            <span class="information-label">Branch</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">
                                {{ $record->warehouse?->branch?->branch_name ?? '-' }}
                            </span>
                        </div>

                        <div class="information-row">
                            <span class="information-label">Department</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">{{ $department }}</span>
                        </div>

                        <div class="information-row">
                            <span class="information-label">Warehouse</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">{{ $warehouse }}</span>
                        </div>

                        <div class="information-row">
                            <span class="information-label">Allocation Journal (COA)</span>
                            <span class="information-separator">:</span>
                            <span class="information-value">
                                {{ $record->allocationJournalCoa
                                    ? $record->allocationJournalCoa->account_code . ' - ' . $record->allocationJournalCoa->account_name
                                    : '-' }}
                            </span>
                        </div>

                    </div>
                </section>

            </div>
        @endif



        {{-- REQUESTED MATERIAL --}}

        
        <div class="section-title material-section-title">
            <svg class="material-section-icon"
                 viewBox="0 0 24 24"
                 fill="none"
                 xmlns="http://www.w3.org/2000/svg">
                <path d="M12 3L3 8L12 13L21 8L12 3Z"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linejoin="round"/>
                <path d="M3 12L12 17L21 12"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linejoin="round"/>
                <path d="M3 16L12 21L21 16"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linejoin="round"/>
            </svg>

            <span>STORE REQUEST ITEMS</span>
        </div>

        <table class="data-table material-table">
    <thead>
        <tr>
            <th style="width:4%">No.</th>
            <th style="width:42%">Item Name / Description</th>
            <th style="width:6%">UOM</th>
            <th style="width:10%">Qty On Hand</th>
            <th style="width:12%">Request Qty</th>
            <th style="width:12%">Approved Qty</th>
            <th style="width:12%">Issued Qty</th>
            <th style="width:12%">Out. Qty</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($record->items as $index => $item)
            <tr>
                <td class="center">{{ $index + 1 }}</td>

                <td class="item-description-cell">
                    <strong>{{ $item->item?->item_code ?? '-' }}</strong>
                    <div>
                        <strong>{{ $item->item?->item_name ?? '-' }}</strong>
                    </div>
                    @if (filled($item->remarks))
                        <div class="item-remarks-cell">
                            {{ $item->remarks }}
                        </div>
                    @endif
                </td>

                <td class="center">
                    {{ $item->uom?->uom_code ?? '-' }}
                </td>
                <td class="number">
                    {{ number_format((float) $item->qty_on_hand_snapshot, 0, ',', '.') }}
                </td>

                <td class="number">
                    {{ number_format((float) $item->request_qty, 0, ',', '.') }}
                </td>

                <td class="number">
                    {{ $isApproved
                        ? number_format((float) $item->request_qty, 0, ',', '.')
                        : '-' }}
                </td>

                <td class="number">
                    {{ $isApproved
                        ? number_format((float) $item->issued_qty, 0, ',', '.')
                        : '-' }}
                </td>

                <td class="number">
                    {{ $isApproved
                        ? number_format((float) $item->outstanding_qty, 0, ',', '.')
                        : '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="center">No material items found.</td>
            </tr>
        @endforelse
    </tbody>
</table>

        {{-- NOTES & FULFILLMENT SUMMARY --}}

        @php
            $totalRequestQty = $record->items->sum(
                fn ($item) => (float) $item->request_qty
            );

            $totalApprovedQty = $isApproved ? $totalRequestQty : 0;

            $totalIssuedQty = $isApproved
                ? $record->items->sum(fn ($item) => (float) $item->issued_qty)
                : 0;

            $totalOutstandingQty = $isApproved
                ? $record->items->sum(fn ($item) => (float) $item->outstanding_qty)
                : 0;
        @endphp


        @if ($pdfMode)
            <table class="pdf-two-column-table pdf-summary-table">
                <tr>
                    {{-- NOTES --}}
                    <td class="pdf-notes-cell">
                        <div class="pdf-summary-heading">
                            NOTES
                        </div>

                        <div class="pdf-notes-content">
                            {{ $purpose }}
                        </div>
                    </td>

                    {{-- FULFILLMENT SUMMARY --}}
                    <td class="pdf-fulfillment-cell">
                        <table class="pdf-fulfillment-table">
                            <tr>
                                <td class="pdf-fulfillment-title" rowspan="2">
                                    FULFILLMENT<br>SUMMARY
                                </td>
                                <td>Requested Qty</td>
                                <td>Approved Qty</td>
                                <td>Issued Qty</td>
                                <td>Out. Qty</td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>{{ number_format($totalRequestQty, 0, ',', '.') }}</strong>
                                </td>
                                <td>
                                    <strong>{{ $isApproved ? number_format($totalApprovedQty, 0, ',', '.') : '-' }}</strong>
                                </td>
                                <td>
                                    <strong>{{ $isApproved ? number_format($totalIssuedQty, 0, ',', '.') : '-' }}</strong>
                                </td>
                                <td>
                                    <strong class="pdf-outstanding-value">{{ $isApproved ? number_format($totalOutstandingQty, 0, ',', '.') : '-' }}</strong>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

        @else
            <div class="sr-summary-grid">

                {{-- NOTES --}}
                <section class="sr-notes-panel">
                    <div class="sr-notes-heading">
                        <svg class="sr-summary-icon"
                             viewBox="0 0 24 24"
                             fill="none"
                             xmlns="http://www.w3.org/2000/svg">
                            <circle cx="12" cy="12" r="9"
                                    stroke="currentColor"
                                    stroke-width="2"/>
                            <path d="M12 11V16"
                                  stroke="currentColor"
                                  stroke-width="2"
                                  stroke-linecap="round"/>
                            <circle cx="12" cy="7.5" r="1"
                                    fill="currentColor"/>
                        </svg>

                        <strong>Notes:</strong>
                    </div>

                    <div class="sr-notes-content">
                        {{ $purpose }}
                    </div>
                </section>

                {{-- FULFILLMENT SUMMARY --}}
                <section class="sr-fulfillment-panel">

                    <div class="sr-fulfillment-heading">
                        <svg class="sr-summary-icon"
                             viewBox="0 0 24 24"
                             fill="none"
                             xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 3L3 8L12 13L21 8L12 3Z"
                                  stroke="currentColor"
                                  stroke-width="1.8"
                                  stroke-linejoin="round"/>
                            <path d="M3 12L12 17L21 12"
                                  stroke="currentColor"
                                  stroke-width="1.8"
                                  stroke-linejoin="round"/>
                            <path d="M3 16L12 21L21 16"
                                  stroke="currentColor"
                                  stroke-width="1.8"
                                  stroke-linejoin="round"/>
                        </svg>

                        <strong>Fulfillment<br>Summary</strong>
                    </div>

                    <div class="sr-fulfillment-metric">
                        <span>Requested Qty</span>
                        <strong>{{ number_format($totalRequestQty, 0, ',', '.') }}</strong>
                    </div>

                    <div class="sr-fulfillment-metric">
                        <span>Approved Qty</span>
                        <strong>{{ $isApproved ? number_format($totalApprovedQty, 0, ',', '.') : '-' }}</strong>
                    </div>

                    <div class="sr-fulfillment-metric">
                        <span>Issued Qty</span>
                        <strong>{{ $isApproved ? number_format($totalIssuedQty, 0, ',', '.') : '-' }}</strong>
                    </div>

                    <div class="sr-fulfillment-metric sr-outstanding-metric">
                        <span>Out.Qty</span>
                        <strong>{{ $isApproved ? number_format($totalOutstandingQty, 0, ',', '.') : '-' }}</strong>
                    </div>

                </section>

            </div>
        @endif

        {{-- C. APPROVAL & RELEASE --}}

        <div class="section-title material-section-title approval-section-title">
    <svg class="material-section-icon"
         viewBox="0 0 24 24"
         fill="none"
         xmlns="http://www.w3.org/2000/svg">
        <path d="M8 4H6C4.9 4 4 4.9 4 6V20H20V6C20 4.9 19.1 4 18 4H16"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linejoin="round"/>
        <path d="M9 3H15V6H9V3Z"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linejoin="round"/>
        <path d="M8 11L10 13L14 9"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"/>
        <path d="M8 17H16"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"/>
    </svg>

    <span>APPROVAL &amp; RELEASE</span>
</div>

        <div class="approval-card-grid">
            @if ($approvalTransaction && $approvalTransaction->steps->isNotEmpty())
                @foreach ($approvalTransaction->steps->sortBy('approval_level') as $step)
                    <section class="approval-card">
                        <div class="approval-card-heading">
                            APPROVAL LEVEL {{ $step->approval_level }}
                        </div>

                        <div class="approval-card-role">
                            {{ $step->role_name ?? $step->role?->name ?? 'Approver' }}
                        </div>

                        <div class="approval-card-field">
                            <span>Approver</span>
                            <strong>{{ $step->approver?->name ?? '-' }}</strong>
                        </div>

                        <div class="approval-card-field">
                            <span>Decision</span>
                            <strong>{{ strtoupper((string) ($step->action ?? $step->status ?? 'PENDING')) }}</strong>
                        </div>

                        <div class="approval-card-field">
                            <span>Date / Time</span>
                            <strong>{{ $step->acted_at?->format('d M Y H:i') ?? '-' }}</strong>
                        </div>
                    </section>
                @endforeach
            @else
                <div class="empty-message">
                    No approval transaction found.
                </div>
            @endif
        </div>

        {{-- D. GOODS ISSUE & RECIPIENT CONFIRMATION --}}

        <div class="section-title material-section-title">
    <svg class="material-section-icon" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="1.8"
         stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
        <path d="M3 10.5 12 4l9 6.5"/>
        <path d="M5 9.5V20h14V9.5"/>
        <path d="M9 20v-6h6v6"/>
        <path d="M8 10h.01M16 10h.01"/>
    </svg>
    <span>RECIPIENT CONFIRMATION</span>
</div>

        @php
    $goodsIssueItemSummary = collect($goodsIssues)
        ->flatMap(function ($goodsIssue) {
            return $goodsIssue->items->map(function ($giItem) use ($goodsIssue) {
                $groupKey = $giItem->store_request_item_id
                    ? 'sr-item-' . $giItem->store_request_item_id
                    : 'item-' . $giItem->item_id . '-uom-' . $giItem->uom_id;

                return [
                    'group_key' => $groupKey,
                    'item_code' => $giItem->item?->item_code ?? '-',
                    'item_name' => $giItem->item?->item_name ?? '-',
                    'uom_code' => $giItem->uom?->uom_code ?? '-',
                    'issued_qty' => $goodsIssue->status === \App\Models\GoodsIssue::STATUS_COMPLETED
                        ? (float) $giItem->issue_qty
                        : 0,
                    'gi_no' => $goodsIssue->gi_no ?? '-',
                ];
            });
        })
        ->groupBy('group_key')
        ->map(function ($rows) {
            $first = $rows->first();

            return [
                'item_code' => $first['item_code'],
                'item_name' => $first['item_name'],
                'uom_code' => $first['uom_code'],
                'issued_qty' => $rows->sum('issued_qty'),
                'gi_numbers' => $rows->pluck('gi_no')->filter()->unique()->values()->all(),
            ];
        })
        ->values();
@endphp

{{-- INDIVIDUAL GI TRANSACTION AND RECIPIENT HISTORY --}}

@forelse ($goodsIssues as $giIndex => $goodsIssue)

    <div class="gi-block">

        <table class="gi-header">
            <tr>
                <td>
                    <strong>GI Number:</strong>
                    {{ $goodsIssue->gi_no ?? '-' }}
                </td>
                <td>
                    <strong>GI Date:</strong>
                    {{ $goodsIssue->gi_date?->format('d M Y') ?? '-' }}
                </td>
                <td>
                    <strong>Status:</strong>
                    {{ $goodsIssue->status }}
                </td>
            </tr>
        </table>

        <table class="recipient-table">
            <tr>
                <td class="recipient-details">
                    <div>
                        <strong>Recipient Name:</strong>
                        {{ $goodsIssue->recipient_name ?? '-' }}
                    </div>
                    <div>
                        <strong>Employee Identifier:</strong>
                        {{ $goodsIssue->recipient_identifier ?? '-' }}
                    </div>
                    <div>
                        <strong>Receipt Confirmed:</strong>
                        {{ $goodsIssue->receipt_confirmed_at?->format('d M Y H:i:s') ?? '-' }}
                    </div>
                </td>

                <td class="signature-cell">
                    <strong>Recipient Signature</strong>

                    @php
                        $signature = $signatureSource($goodsIssue);
                    @endphp

                    @if ($signature)
                        <img src="{{ $signature }}"
                             class="signature-image"
                             alt="Recipient Signature">
                    @else
                        <div class="signature-empty">
                            Signature unavailable
                        </div>
                    @endif
                </td>
            </tr>
        </table>

    </div>

@empty

    <div class="empty-message">
        No Goods Issue documents linked to this Store Request.
    </div>

@endforelse

        {{-- E. DOCUMENT CONTROL --}}

        <div class="section-title material-section-title">
    <svg class="material-section-icon" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="1.8"
         stroke-linecap="round" stroke-linejoin="round"
         aria-hidden="true">
        <path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/>
        <path d="M14 3v5h5"/>
        <path d="m9 15 2 2 4-4"/>
    </svg>
    <span>DOCUMENT CONTROL</span>
</div>

        <table class="control-table verification-control-table">
            <tr>
                {{-- QR CODE --}}
                <td class="verification-qr-cell">
                    @if ($verificationQr)
                    <div class="verification-qr">
                        @if ($pdfMode)
                            <img
                                src="{{ $verificationQr }}"
                                alt="Store Request Verification QR Code"
                                class="verification-qr-image"
                            >
                        @else
                            {!! $verificationQr !!}
                        @endif
                    </div>
                    @endif
                </td>

                {{-- DOCUMENT NUMBER --}}
                <td>
                    <strong>Document Number</strong>
                    <div>{{ $documentNumber }}</div>
                </td>

                {{-- PRINTED ON --}}
                <td>
                    <strong>Printed On</strong>
                    <div>{{ $printedAt }}</div>
                </td>

                {{-- SYSTEM --}}
                <td>
                    <strong>System</strong>
                    <div>Nexus ERP 2.0</div>
                </td>
            </tr>
        </table>

    </div>
</div>

<style>

    @if (! $pdfMode && ! empty($poppinsFonts[400]))
    @font-face {
        font-family: 'Poppins';
        font-style: normal;
        font-weight: 400;
        src: url('{{ $poppinsFonts[400] }}') format('truetype');
    }
    @endif

    @if (! $pdfMode && ! empty($poppinsFonts[500]))
    @font-face {
        font-family: 'Poppins';
        font-style: normal;
        font-weight: 500;
        src: url('{{ $poppinsFonts[500] }}') format('truetype');
    }
    @endif

    @if (! $pdfMode && ! empty($poppinsFonts[600]))
    @font-face {
        font-family: 'Poppins';
        font-style: normal;
        font-weight: 600;
        src: url('{{ $poppinsFonts[600] }}') format('truetype');
    }
    @endif

    @if (! $pdfMode && ! empty($poppinsFonts[700]))
    @font-face {
        font-family: 'Poppins';
        font-style: normal;
        font-weight: 700;
        src: url('{{ $poppinsFonts[700] }}') format('truetype');
    }
    @endif

    .sr-print-wrapper {
        color: #1e293b;
        font-family: 'Poppins', sans-serif;
        font-size: 10px;
        font-weight: 400;
    }

    .sr-print-wrapper *,
    .sr-print-wrapper *::before,
    .sr-print-wrapper *::after {
        font-family: 'Poppins', sans-serif;
    }

    /* DomPDF: use its bundled font; never register Base64 Poppins here. */
    .sr-document-pdf,
    .sr-document-pdf * {
        font-family: 'DejaVu Sans', sans-serif !important;
    }

    .sr-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding: 13px 16px;
        background: #fff;
        border: 1px solid #dbe2ea;
        border-radius: 9px;
    }

    .toolbar-label {
        color: #64748b;
        font-size: 9px;
        font-weight: bold;
        letter-spacing: 1px;
    }

    .toolbar-number {
        margin-top: 4px;
        font-weight: bold;
        font-size: 13px;
    }

    .toolbar-actions {
        display: flex;
        gap: 8px;
    }

    .toolbar-button {
        display: inline-block;
        padding: 9px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        color: #334155;
        text-decoration: none;
        font-size: 11px;
        font-weight: bold;
        cursor: pointer;
    }

    .toolbar-primary {
        background: #17365d;
        color: #fff;
        border-color: #17365d;
    }

    .sr-document {
        width: 210mm;
        min-height: 297mm;
        margin: auto;
        padding: 12mm;
        background: white;
        border: 1px solid #e2e8f0;
        box-sizing: border-box;
    }


    .company-header-shell {
        width: 100%;
        border: 1px solid #aebdcc;
        border-radius: 8px;
        padding: 7px;
        box-sizing: border-box;
        background: #fff;
        margin-bottom: 12px;
    }

    .company-header {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .company-logo {
        width: 10%;
        text-align: center;
        vertical-align: middle;
        padding: 5px;
    }

    .company-logo img {
        display: block;
        width: 68px;
        max-width: 100%;
        max-height: 65px;
        object-fit: contain;
        margin: auto;
    }

    .company-divider-cell {
        width: 2%;
        vertical-align: middle;
        padding: 0;
    }

    .company-divider {
        width: 2px;
        height: 58px;
        margin: auto;
        background: #17365d;
    }

    .company-information {
        width: 48%;
        vertical-align: middle;
        padding: 5px 10px;
        color: #334155;
    }

    .company-name {
        color: #17365d;
        font-size: 15px;
        font-weight: 700;
        line-height: 1.35;
    }

    .company-tagline {
        margin-top: 3px;
        font-size: 8px;
        line-height: 1.5;
    }

    .company-service {
        font-size: 8px;
        line-height: 1.5;
    }

    .company-contact {
        display: flex;
        flex-wrap: wrap;
        gap: 3px 10px;
        margin-top: 4px;
        font-size: 7px;
        line-height: 1.5;
    }

    .document-heading {
        width: 40%;
        padding: 0;
        vertical-align: middle;
        border: 1px solid #aebdcc;
        border-radius: 7px;
        overflow: hidden;
    }

    .document-title {
        padding: 6px 5px;
        background: #174e6b;
        color: #fff;
        font-size: 17px;
        font-weight: 700;
        text-align: center;
    }

    .document-meta {
        display: grid;
        grid-template-columns: 65px 12px 1fr;
        align-items: center;
        padding: 5px 8px;
        border-top: 1px solid #d5dee8;
        font-size: 9px;
    }

    .meta-label {
        font-weight: 700;
    }

    .meta-separator {
        text-align: center;
    }

    .document-status {
        display: inline-block;
        color: #15803d;
        font-weight: 700;
        font-size: 9px;
    }

    .status-row {
        background: #f8fafc;
    }

    .header-line {
        display: none;
    }


    /* REQUEST & ORGANIZATION INFORMATION */

    .information-panels {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        width: 100%;
        margin: 12px 0 16px;
        align-items: stretch;
    }

    .information-panel {
        border: 1px solid #aebdcc;
        border-radius: 7px;
        overflow: hidden;
        background: #fff;
        min-width: 0;
    }

    .information-panel-heading {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 30px;
        padding: 6px 10px;
        background: #dcecf8;
        color: #17365d;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .2px;
    }

    .panel-icon {
        color: #174e6b;
        font-size: 15px;
        line-height: 1;
    }

    .information-panel-body {
        padding: 3px 10px 5px;
    }

    .information-row {
        display: grid;
        grid-template-columns: 27% 12px minmax(0, 1fr);
        align-items: start;
        gap: 4px;
        padding: 4px 0;
        border-bottom: 1px solid #d5dee8;
        font-size: 9px;
        line-height: 1.45;
    }

    .information-row:last-child {
        border-bottom: none;
    }

    .information-label {
        font-weight: 700;
        color: #1e293b;
    }

    .information-separator {
        text-align: center;
        font-weight: 600;
    }

    .information-value {
        min-width: 0;
        color: #1e293b;
        overflow-wrap: anywhere;
    }

    .section-title {
        margin-top: 16px;
        margin-bottom: 7px;
        padding: 7px 9px;
        background: #17365d;
        color: white;
        font-weight: bold;
        font-size: 10px;
        letter-spacing: .3px;
    }


    /* REQUESTED MATERIAL SECTION HEADER */

    .material-section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 36px;
        padding: 7px 12px;
        background: linear-gradient(90deg, #dcecf8 0%, #c6e0f4 100%);
        color: #17365d;
        border: 1px solid #b8d3e8;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .2px;
    }

    .material-section-icon {
        width: 22px;
        height: 22px;
        flex-shrink: 0;
        color: #174e6b;
    }

    .information-table,
    .data-table,
    .gi-header,
    .recipient-table,
    .control-table {
        width: 100%;
        border-collapse: collapse;
    }

    .information-table td {
        padding: 6px 7px;
        border: 1px solid #cbd5e1;
        vertical-align: top;
        line-height: 1.4;
    }

    .field-label {
        width: 16%;
        background: #f1f5f9;
        font-weight: bold;
    }

    .field-value {
        width: 34%;
    }

    .data-table {
        font-size: 8px;
    }

    .data-table th {
        padding: 7px 5px;
        background: #17365d;
        color: white;
        border: 1px solid #17365d;
        text-align: center;
    }

    .data-table td {
        padding: 6px 5px;
        border: 1px solid #cbd5e1;
        vertical-align: top;
        line-height: 1.4;
    }

    .center {
        text-align: center;
    }

    .number {
        text-align: right;
        white-space: nowrap;
    }


    /* REQUESTED MATERIAL - PREVIEW ONLY */

    .material-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        font-size: 8.5px;
        color: #1e293b;
    }

    .material-table thead {
        display: table-header-group;
    }

    .material-table thead th {
        padding: 9px 5px;
        background: #17365d;
        color: #ffffff;
        border: 1px solid #17365d;
        text-align: center;
        vertical-align: middle;
        font-size: 8px;
        font-weight: 700;
        line-height: 1.35;
        overflow-wrap: break-word;
    }

    .material-table tbody td {
        padding: 8px 6px;
        border: 1px solid #cbd5e1;
        vertical-align: middle;
        line-height: 1.5;
        background: #ffffff;
    }

    .material-table tbody tr:nth-child(even) td {
        background: #f8fafc;
    }

    .material-table tbody tr {
        page-break-inside: avoid;
    }

    .material-table tbody td:first-child {
        text-align: center;
        color: #475569;
    }

    .material-table tbody td:nth-child(2) {
        overflow-wrap: anywhere;
    }

    .material-table tbody td:nth-child(2) strong {
        display: block;
        color: #17365d;
        font-weight: 700;
        margin-bottom: 2px;
    }

    .material-table tbody td:nth-child(2) div {
        color: #334155;
        font-weight: 400;
    }

    .material-table .center {
        text-align: center;
    }

    .material-table .number {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .gi-block {
        margin-bottom: 12px;
        page-break-inside: avoid;
    }

    .gi-header td {
        padding: 7px;
        background: #edf2f7;
        border: 1px solid #cbd5e1;
        font-size: 8px;
    }

    .recipient-table {
        margin-top: 5px;
        page-break-inside: avoid;
    }

    .recipient-table td {
        padding: 8px;
        border: 1px solid #cbd5e1;
        vertical-align: top;
    }

    .recipient-details {
        width: 65%;
        line-height: 1.9;
    }

    .signature-cell {
        width: 35%;
        text-align: center;
    }

    .signature-image {
        display: block;
        max-width: 150px;
        max-height: 65px;
        margin: 8px auto 0;
    }

    .signature-empty {
        margin-top: 15px;
        color: #94a3b8;
        font-style: italic;
    }

    .empty-message {
        padding: 12px;
        border: 1px solid #cbd5e1;
        text-align: center;
        color: #64748b;
    }

    .control-table td {
        width: 33.33%;
        padding: 8px;
        border: 1px solid #cbd5e1;
        text-align: center;
        line-height: 1.6;
    }

    .document-disclaimer {
        margin-top: 9px;
        text-align: center;
        color: #94a3b8;
        font-size: 8px;
        font-style: italic;
        line-height: 1.5;
    }

    .material-table .item-code-cell {
        color: #17365d;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .material-table .item-description-cell {
        overflow-wrap: anywhere;
    }

    .material-table .item-description-cell strong {
        display: block;
        color: #17365d;
        font-size: 8.5px;
        font-weight: 700;
        margin-bottom: 3px;
    }

    .material-table .item-description-cell div {
        color: #64748b;
        font-size: 7.5px;
        font-weight: 400;
        line-height: 1.45;
    }

    .material-table .item-remarks-cell {
        color: #475569;
        font-size: 7.5px;
        overflow-wrap: anywhere;
    }

    /* NOTES & FULFILLMENT SUMMARY - COMPACT DESIGN */

    .sr-summary-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 12px;
        margin-bottom: 16px;
        page-break-inside: avoid;
        align-items: stretch;
    }

    .sr-notes-panel {
        display: flex;
        flex-direction: column;
        padding: 10px 12px;
        border: 1px solid #cbddeb;
        border-radius: 7px;
        background: linear-gradient(100deg, #e8f3fc 0%, #f2f8fd 100%);
        min-height: 72px;
    }

    .sr-notes-heading {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #17365d;
        font-size: 9px;
        font-weight: 700;
    }

    .sr-summary-icon {
        width: 22px;
        height: 22px;
        flex: 0 0 22px;
        color: #174e6b;
    }

    .sr-notes-content {
        padding: 5px 0 0 31px;
        color: #334155;
        font-size: 8px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .sr-fulfillment-panel {
        display: grid;
        grid-template-columns: 1.15fr repeat(4, minmax(0, 1fr));
        align-items: center;
        border: 1px solid #cbddeb;
        border-radius: 7px;
        background: linear-gradient(100deg, #e8f3fc 0%, #f0fbf7 100%);
        min-height: 72px;
        overflow: hidden;
    }

    .sr-fulfillment-heading {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 9px;
        color: #17365d;
        font-size: 9px;
        font-weight: 700;
        line-height: 1.35;
    }

    .sr-fulfillment-metric {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-width: 0;
        min-height: 42px;
        padding: 5px 3px;
        border-left: 1px solid #b8c9d8;
        text-align: center;
    }

    .sr-fulfillment-metric span {
        color: #334155;
        font-size: 7px;
        line-height: 1.3;
    }

    .sr-fulfillment-metric strong {
        color: #0f172a;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.2;
    }

    .sr-outstanding-metric strong {
        color: #15803d;
    }

    @media screen and (max-width: 700px) {
        .sr-summary-grid {
            grid-template-columns: 1fr;
        }

        .sr-fulfillment-panel {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .sr-fulfillment-heading {
            grid-column: 1 / -1;
            border-bottom: 1px solid #cbddeb;
        }
    }
    /* APPROVAL & RELEASE CARDS */
    .approval-section-title {
        margin-top: 14px;
    }

    .approval-card-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-top: 9px;
        margin-bottom: 14px;
    }

    .approval-card {
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        background: #ffffff;
        overflow: hidden;
        page-break-inside: avoid;
    }

    .approval-card-heading {
        padding: 7px 9px;
        background: #17365d;
        color: #ffffff;
        font-size: 7.5px;
        font-weight: 700;
        letter-spacing: .35px;
    }

    .approval-card-role {
        padding: 8px 9px 5px;
        color: #17365d;
        font-size: 9px;
        font-weight: 700;
    }

    .approval-card-field {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 9px;
        color: #64748b;
        font-size: 7.5px;
        border-bottom: 1px solid #f1f5f9;
    }

    .approval-card-field strong {
        color: #334155;
        text-align: right;
        font-weight: 600;
    }

    .approval-card-remarks {
        padding: 7px 9px;
        color: #64748b;
        font-size: 7.5px;
    }

    .approval-card-remarks div {
        margin-top: 3px;
        color: #334155;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    @media screen and (max-width: 700px) {
        .sr-summary-grid,
        .approval-card-grid {
            grid-template-columns: 1fr;
        }
    }

    @page {
        size: A4 portrait;
        margin: 10mm;
    }

    @media print {

        body {
            background: white !important;
        }

        nav,
        header,
        aside,
        .fi-sidebar,
        .fi-topbar,
        .fi-header,
        .fi-breadcrumbs,
        .sr-toolbar {
            display: none !important;
        }

        .fi-main {
            padding: 0 !important;
        }

        .sr-document {
            width: 210mm;
            min-height: 297mm;
            margin: 0;
            padding: 12mm;
            border: none;
            box-shadow: none;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }

    @media screen {

        .sr-document {
            box-shadow: 0 2px 12px rgba(15, 23, 42, .10);
        }
    }

    .verification-control-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }

    .verification-control-table .verification-qr-cell {
        width: 9%;
        padding: 3px;
        vertical-align: middle;
        text-align: center;
    }

    .verification-control-table td:not(.verification-qr-cell) {
        width: 30.33%;
        padding: 8px 5px;
        text-align: center;
        vertical-align: middle;
    }

    .verification-qr {
        width: 58px;
        height: 58px;
        margin: 0 auto;
    }

    .verification-qr svg {
        display: block;
        width: 58px;
        height: 58px;
    }    



    /* ==========================================================
       DOMPDF EXPORT OVERRIDES - PRINT VIEW ALIGNMENT
       Use floats / inline-block instead of simulated DIV tables.
       This preserves the two-column Preview composition while
       avoiding DomPDF Cellmap errors from display: table-cell.
       ========================================================== */
    .sr-document-pdf {
        display: block !important;
        width: 190mm !important;
        max-width: 190mm !important;
        min-height: 0 !important;
        margin: 0 auto !important;
        padding: 0 !important;
        border: 0 !important;
        box-sizing: border-box !important;
        background: #fff !important;
        font-family: 'DejaVu Sans', sans-serif !important;
        font-size: 8px !important;
        overflow: visible !important;
    }

    .sr-document-pdf,
    .sr-document-pdf * {
        font-family: 'DejaVu Sans', sans-serif !important;
        box-sizing: border-box !important;
    }

    .sr-document-pdf .company-header-shell {
        padding: 6px !important;
        margin-bottom: 8px !important;
        border: 1px solid #aebdcc !important;
        border-radius: 7px !important;
    }
    .sr-document-pdf .company-header { width: 100% !important; table-layout: fixed !important; }
    .sr-document-pdf .company-logo { width: 10% !important; }
    .sr-document-pdf .company-logo img { width: 54px !important; max-height: 52px !important; }
    .sr-document-pdf .company-information { width: 48% !important; padding: 3px 6px !important; }
    .sr-document-pdf .company-name { font-size: 10px !important; }
    .sr-document-pdf .company-tagline,
    .sr-document-pdf .company-service { font-size: 6px !important; }
    .sr-document-pdf .company-contact { display: block !important; font-size: 5px !important; }
    .sr-document-pdf .document-heading { width: 40% !important; }
    .sr-document-pdf .document-title { font-size: 12px !important; padding: 6px 4px !important; }
    .sr-document-pdf .document-meta { display: block !important; padding: 4px 5px !important; font-size: 6px !important; }
    .sr-document-pdf .meta-label { display: inline-block !important; width: 42px !important; }
    .sr-document-pdf .meta-separator { display: inline-block !important; width: 8px !important; }

    /* Request + Organization: two equal columns, as in Print View. */
    .sr-document-pdf .information-panels {
        display: block !important;
        width: 100% !important;
        margin: 8px 0 10px !important;
        overflow: hidden !important;
    }
    .sr-document-pdf .information-panel {
        display: block !important;
        float: left !important;
        width: 49% !important;
        margin: 0 1% 0 0 !important;
        border: 1px solid #aebdcc !important;
        border-radius: 6px !important;
        background: #fff !important;
        page-break-inside: avoid !important;
    }
    .sr-document-pdf .information-panel + .information-panel {
        float: right !important;
        margin: 0 !important;
    }
    .sr-document-pdf .information-panel-heading {
        display: block !important;
        min-height: 0 !important;
        padding: 6px 8px !important;
        background: #dcecf8 !important;
        color: #17365d !important;
        font-size: 7px !important;
    }
    .sr-document-pdf .information-panel-body { padding: 3px 7px !important; }
    .sr-document-pdf .information-row {
        display: block !important;
        padding: 3px 0 !important;
        font-size: 6px !important;
        line-height: 1.35 !important;
    }
    .sr-document-pdf .information-label { display: inline-block !important; width: 31% !important; }
    .sr-document-pdf .information-separator { display: inline-block !important; width: 5% !important; }
    .sr-document-pdf .information-value { display: inline-block !important; width: 62% !important; }

    .sr-document-pdf .material-section-title {
        display: block !important;
        clear: both !important;
        float: none !important;
        position: relative !important;
        width: 100% !important;
        min-height: 0 !important;
        height: auto !important;
        margin: 9px 0 5px !important;
        padding: 6px 8px !important;
        background: #cfe4f3 !important;
        border: 1px solid #b8d3e8 !important;
        color: #17365d !important;
        font-size: 8px !important;
        overflow: hidden !important;
    }
    .sr-document-pdf .material-section-icon { width: 14px !important; height: 14px !important; vertical-align: middle !important; }
    .sr-document-pdf .material-table { width: 100% !important; table-layout: fixed !important; font-size: 6px !important; }
    .sr-document-pdf .material-table th { padding: 6px 2px !important; font-size: 5.5px !important; line-height: 1.2 !important; background: #17365d !important; color: #fff !important; }
    .sr-document-pdf .material-table td { padding: 5px 2px !important; font-size: 6px !important; }
    .sr-document-pdf .material-table td strong { font-size: 6px !important; }
    .sr-document-pdf .material-table td div { font-size: 5.5px !important; }
    /* Material table: total width 100% */
    .sr-document-pdf .material-table th:nth-child(1),
    .sr-document-pdf .material-table td:nth-child(1) {
        width: 4% !important;
    }

    .sr-document-pdf .material-table th:nth-child(2),
    .sr-document-pdf .material-table td:nth-child(2) {
        width: 34% !important;
    }

    .sr-document-pdf .material-table th:nth-child(3),
    .sr-document-pdf .material-table td:nth-child(3) {
        width: 6% !important;
    }

    .sr-document-pdf .material-table th:nth-child(4),
    .sr-document-pdf .material-table td:nth-child(4) {
        width: 10% !important;
    }

    .sr-document-pdf .material-table th:nth-child(5),
    .sr-document-pdf .material-table td:nth-child(5) {
        width: 11% !important;
    }

    .sr-document-pdf .material-table th:nth-child(6),
    .sr-document-pdf .material-table td:nth-child(6) {
        width: 11% !important;
    }

    .sr-document-pdf .material-table th:nth-child(7),
    .sr-document-pdf .material-table td:nth-child(7) {
        width: 12% !important;
    }

    .sr-document-pdf .material-table th:nth-child(8),
    .sr-document-pdf .material-table td:nth-child(8) {
        width: 12% !important;
    }

    /* Notes + fulfillment: side-by-side, matching the Preview. */
    .sr-document-pdf .sr-summary-grid {
        display: block !important;
        width: 100% !important;
        margin: 8px 0 10px !important;
        overflow: hidden !important;
    }

    .sr-document-pdf .approval-section-title {
        clear: both !important;
        float: none !important;
        position: relative !important;
        width: 100% !important;
        height: auto !important;
        overflow: hidden !important;
    }

    .sr-document-pdf .approval-card-grid {
        clear: both !important;
        float: none !important;
        position: relative !important;
        width: 100% !important;
        overflow: hidden !important;
    }

    .sr-document-pdf .material-table {
        clear: both !important;
        position: relative !important;
    }    

    .sr-document-pdf .sr-notes-panel {
        display: block !important;
        float: left !important;
        width: 39% !important;
        min-height: 60px !important;
        margin: 0 !important;
        padding: 7px !important;
        border: 1px solid #cbddeb !important;
        border-radius: 6px !important;
        background: #edf6fb !important;
    }
    .sr-document-pdf .sr-fulfillment-panel {
        display: block !important;
        float: right !important;
        width: 59% !important;
        min-height: 60px !important;
        margin: 0 !important;
        padding: 5px 3px !important;
        border: 1px solid #cbddeb !important;
        border-radius: 6px !important;
        background: #eff8f5 !important;
        overflow: hidden !important;
    }
    .sr-document-pdf .sr-notes-heading,
    .sr-document-pdf .sr-fulfillment-heading {
        display: inline-block !important;
        vertical-align: middle !important;
        font-size: 6.5px !important;
    }
    .sr-document-pdf .sr-notes-content { padding: 4px 0 0 18px !important; font-size: 6px !important; line-height: 1.45 !important; }
    .sr-document-pdf .sr-summary-icon { width: 14px !important; height: 14px !important; vertical-align: middle !important; }
    .sr-document-pdf .sr-fulfillment-heading { width: 22% !important; padding: 3px !important; }
    .sr-document-pdf .sr-fulfillment-metric {
        display: inline-block !important;
        width: 18.5% !important;
        padding: 4px 1px !important;
        vertical-align: middle !important;
        border-left: 1px solid #b8c9d8 !important;
        text-align: center !important;
    }
    .sr-document-pdf .sr-fulfillment-metric span { display: block !important; font-size: 5px !important; }
    .sr-document-pdf .sr-fulfillment-metric strong { display: block !important; font-size: 8px !important; }

    /* Approval cards remain in a compact two-column flow. */
    .sr-document-pdf .approval-card-grid { display: block !important; width: 100% !important; margin: 6px 0 10px !important; overflow: hidden !important; }
    .sr-document-pdf .approval-card { display: inline-block !important; width: 48.5% !important; margin: 0 1% 6px 0 !important; vertical-align: top !important; border: 1px solid #cbd5e1 !important; background: #fff !important; page-break-inside: avoid !important; }
    .sr-document-pdf .approval-card-heading { padding: 5px 7px !important; background: #17365d !important; color: #fff !important; font-size: 6px !important; }
    .sr-document-pdf .approval-card-role { padding: 6px 7px 3px !important; font-size: 7px !important; }
    .sr-document-pdf .approval-card-field { display: block !important; padding: 3px 7px !important; font-size: 6px !important; }
    .sr-document-pdf .approval-card-field span { display: inline-block !important; width: 35% !important; }
    .sr-document-pdf .approval-card-field strong { display: inline-block !important; width: 63% !important; text-align: right !important; }

    .sr-document-pdf .gi-block { margin-bottom: 7px !important; page-break-inside: avoid !important; }
    .sr-document-pdf .gi-header,
    .sr-document-pdf .recipient-table,
    .sr-document-pdf .control-table { width: 100% !important; table-layout: fixed !important; border-collapse: collapse !important; }
    .sr-document-pdf .gi-header td { padding: 6px !important; background: #edf2f7 !important; border: 1px solid #cbd5e1 !important; font-size: 6px !important; }
    .sr-document-pdf .recipient-table { margin-top: 4px !important; }
    .sr-document-pdf .recipient-table td { padding: 7px !important; border: 1px solid #cbd5e1 !important; font-size: 6px !important; }
    .sr-document-pdf .recipient-details { width: 65% !important; line-height: 1.8 !important; }
    .sr-document-pdf .signature-cell { width: 35% !important; }
    .sr-document-pdf .signature-image { max-width: 105px !important; max-height: 45px !important; }
    .sr-document-pdf .control-table td { padding: 6px !important; border: 1px solid #cbd5e1 !important; font-size: 6px !important; }
    .sr-document-pdf .verification-control-table .verification-qr-cell {
        width: 11% !important;
        padding: 4px !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    .sr-document-pdf .verification-control-table td:not(.verification-qr-cell) {
        width: 29.67% !important;
        padding: 8px 5px !important;
        text-align: center !important;
        vertical-align: middle !important;
    }
    .sr-document-pdf .verification-qr svg { width: 52px !important; height: 52px !important; }
    .sr-document-pdf .document-disclaimer { font-size: 5px !important; }
    .sr-document-pdf .section-title { background: #cfe4f3 !important; color: #17365d !important; }
    .sr-document-pdf .approval-card,
    .sr-document-pdf .information-panel,
    .sr-document-pdf .sr-notes-panel,
    .sr-document-pdf .sr-fulfillment-panel,
    .sr-document-pdf .recipient-table,
    .sr-document-pdf .control-table,
    .sr-document-pdf .material-table tr { page-break-inside: avoid !important; }

    @page {
        size: A4 portrait;
        margin: 10mm;
    }


    /* =====================================================
       PDF V5 - REAL HTML TABLE LAYOUT
       ===================================================== */

    .sr-document-pdf .pdf-two-column-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: separate !important;
        border-spacing: 8px 0 !important;
        margin: 8px -8px 12px !important;
    }

    .sr-document-pdf .pdf-two-column-table > tbody > tr > td {
        width: 50% !important;
        padding: 0 !important;
        vertical-align: top !important;
    }

    .sr-document-pdf .pdf-information-table > tbody > tr > td {
        border: 1px solid #aebdcc !important;
        background: #ffffff !important;
    }

    .sr-document-pdf .pdf-panel-heading {
        padding: 7px 8px !important;
        background: #dcecf8 !important;
        color: #17365d !important;
        font-size: 7px !important;
        font-weight: bold !important;
    }

    .sr-document-pdf .pdf-detail-table {
        width: 100% !important;
        border-collapse: collapse !important;
        table-layout: fixed !important;
    }

    .sr-document-pdf .pdf-detail-table th,
    .sr-document-pdf .pdf-detail-table td {
        padding: 5px 6px !important;
        border-bottom: 1px solid #d5dee8 !important;
        color: #1e293b !important;
        font-size: 6px !important;
        line-height: 1.4 !important;
        vertical-align: top !important;
        text-align: left !important;
    }

    .sr-document-pdf .pdf-detail-table th {
        width: 34% !important;
        font-weight: bold !important;
    }

    .sr-document-pdf .pdf-detail-table td:nth-child(2) {
        width: 5% !important;
        text-align: center !important;
    }

    .sr-document-pdf .pdf-detail-table td:nth-child(3) {
        width: 61% !important;
        overflow-wrap: break-word !important;
    }

    .sr-document-pdf .pdf-detail-table tr:last-child th,
    .sr-document-pdf .pdf-detail-table tr:last-child td {
        border-bottom: 0 !important;
    }

    /* =====================================================
       PDF V5B - NOTES & FULFILLMENT SUMMARY
       Real HTML table layout for DomPDF
       ===================================================== */

    .sr-document-pdf .pdf-summary-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: separate !important;
        border-spacing: 7px 0 !important;
        margin: 8px -7px 10px !important;
        page-break-inside: avoid !important;
    }

    .sr-document-pdf .pdf-summary-table > tbody > tr > td {
        vertical-align: middle !important;
        padding: 7px !important;
        border: 1px solid #cbddeb !important;
    }

    .sr-document-pdf .pdf-notes-cell {
        width: 39% !important;
        background: #edf6fb !important;
    }

    .sr-document-pdf .pdf-fulfillment-cell {
        width: 61% !important;
        background: #eff8f5 !important;
    }

    .sr-document-pdf .pdf-summary-heading {
        margin-bottom: 8px !important;
        color: #17365d !important;
        font-size: 7px !important;
        font-weight: bold !important;
    }

    .sr-document-pdf .pdf-notes-content {
        color: #334155 !important;
        font-size: 6px !important;
        line-height: 1.5 !important;
        overflow-wrap: break-word !important;
    }

    .sr-document-pdf .pdf-fulfillment-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
    }

    .sr-document-pdf .pdf-fulfillment-table td {
        width: 19% !important;
        padding: 5px 2px !important;
        border-left: 1px solid #b8c9d8 !important;
        color: #334155 !important;
        font-size: 5px !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    .sr-document-pdf .pdf-fulfillment-table .pdf-fulfillment-title {
        width: 24% !important;
        border-left: 0 !important;
        color: #17365d !important;
        font-size: 6px !important;
        font-weight: bold !important;
        line-height: 1.4 !important;
    }

    .sr-document-pdf .pdf-fulfillment-table strong {
        color: #0f172a !important;
        font-size: 8px !important;
        font-weight: bold !important;
    }

    .sr-document-pdf .pdf-fulfillment-table .pdf-outstanding-value {
        color: #15803d !important;
    }
    .sr-document-pdf .verification-qr {
        width: 58px !important;
        height: 58px !important;
        margin: 0 auto !important;
        text-align: center !important;
    }

    .sr-document-pdf .verification-qr-image {
        display: block !important;
        width: 58px !important;
        height: 58px !important;
        margin: 0 auto !important;
    }

    /* =====================================================
       PDF V7A - FINAL PAGE & TABLE NORMALIZATION
       ===================================================== */

    /* Consistent vertical rhythm */
    .sr-document-pdf .company-header-shell {
        margin-bottom: 8px !important;
    }

    .sr-document-pdf .pdf-information-table {
        margin-top: 6px !important;
        margin-bottom: 9px !important;
    }

    .sr-document-pdf .material-section-title {
        margin-top: 8px !important;
        margin-bottom: 5px !important;
        padding: 6px 9px !important;
    }

    /* Material table spacing */
    .sr-document-pdf .material-table {
        margin-top: 0 !important;
        margin-bottom: 8px !important;
        border-collapse: collapse !important;
    }

    .sr-document-pdf .material-table thead th {
        padding: 7px 3px !important;
        line-height: 1.3 !important;
        vertical-align: middle !important;
    }

    .sr-document-pdf .material-table tbody td {
        padding: 6px 4px !important;
        line-height: 1.45 !important;
        vertical-align: middle !important;
    }

    .sr-document-pdf .material-table tbody td:nth-child(2) {
        padding-left: 6px !important;
        padding-right: 6px !important;
    }

    /* Numeric columns */
    .sr-document-pdf .material-table tbody td:nth-child(4),
    .sr-document-pdf .material-table tbody td:nth-child(5),
    .sr-document-pdf .material-table tbody td:nth-child(6),
    .sr-document-pdf .material-table tbody td:nth-child(7),
    .sr-document-pdf .material-table tbody td:nth-child(8) {
        text-align: right !important;
        padding-right: 5px !important;
        white-space: nowrap !important;
    }

    /* Notes and fulfillment spacing */
    .sr-document-pdf .pdf-summary-table {
        margin-top: 7px !important;
        margin-bottom: 9px !important;
    }

    .sr-document-pdf .pdf-summary-table > tbody > tr > td {
        padding: 8px !important;
        vertical-align: middle !important;
    }

    /* Approval table spacing */
    .sr-document-pdf .approval-section-title {
        margin-top: 9px !important;
        margin-bottom: 5px !important;
    }

    .sr-document-pdf .approval-card-grid {
        margin-top: 5px !important;
        margin-bottom: 9px !important;
    }

    .sr-document-pdf .approval-card-field {
        padding-top: 4px !important;
        padding-bottom: 4px !important;
    }

    /* Goods Issue and recipient tables */
    .sr-document-pdf .gi-block {
        margin-bottom: 8px !important;
    }

    .sr-document-pdf .gi-header td {
        padding: 7px !important;
        vertical-align: middle !important;
    }

    .sr-document-pdf .recipient-table {
        margin-top: 4px !important;
    }

    .sr-document-pdf .recipient-table td {
        padding: 8px !important;
        vertical-align: middle !important;
    }

    /* Document control */
    .sr-document-pdf .verification-control-table {
        margin-top: 0 !important;
        margin-bottom: 0 !important;
    }

    .sr-document-pdf .verification-control-table td {
        padding: 7px 5px !important;
        vertical-align: middle !important;
    }

    .sr-document-pdf .verification-qr,
    .sr-document-pdf .verification-qr-image {
        width: 58px !important;
        height: 58px !important;
    }


    /* =====================================================
       PDF V7B - INFORMATION TABLE COLUMN ALIGNMENT
       REQUEST & ORGANIZATION
       ===================================================== */

    /* Two panels: identical width and spacing */
    .sr-document-pdf .pdf-information-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: separate !important;
        border-spacing: 8px 0 !important;
        margin: 6px -8px 9px !important;
    }

    .sr-document-pdf .pdf-information-table > tbody > tr > td {
        width: 50% !important;
        padding: 0 !important;
        vertical-align: top !important;
        border: 1px solid #aebdcc !important;
        background: #ffffff !important;
    }

    /* Identical panel heading */
    .sr-document-pdf .pdf-panel-heading {
        display: block !important;
        height: 27px !important;
        padding: 7px 8px !important;
        background: #dcecf8 !important;
        color: #17365d !important;
        font-size: 7px !important;
        font-weight: bold !important;
        line-height: 13px !important;
        vertical-align: middle !important;
    }

    /* Fixed three-column detail table */
    .sr-document-pdf .pdf-detail-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        border-spacing: 0 !important;
        margin: 0 !important;
    }

    /* Consistent row height and cell alignment */
    .sr-document-pdf .pdf-detail-table tr {
        height: 26px !important;
    }

    .sr-document-pdf .pdf-detail-table th,
    .sr-document-pdf .pdf-detail-table td {
        height: 26px !important;
        padding-top: 5px !important;
        padding-bottom: 5px !important;
        border-bottom: 1px solid #d5dee8 !important;
        color: #1e293b !important;
        font-size: 6px !important;
        line-height: 1.35 !important;
        vertical-align: middle !important;
    }

    /* Column 1: label */
    .sr-document-pdf .pdf-detail-table th {
        width: 32% !important;
        padding-left: 7px !important;
        padding-right: 2px !important;
        text-align: left !important;
        font-weight: bold !important;
        white-space: nowrap !important;
    }

    /* Column 2: separator */
    .sr-document-pdf .pdf-detail-table td:nth-child(2) {
        width: 4% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        text-align: center !important;
    }

    /* Column 3: value */
    .sr-document-pdf .pdf-detail-table td:nth-child(3) {
        width: 64% !important;
        padding-left: 5px !important;
        padding-right: 6px !important;
        text-align: left !important;
        overflow-wrap: break-word !important;
    }

    /* Remove bottom border on final row */
    .sr-document-pdf .pdf-detail-table tr:last-child th,
    .sr-document-pdf .pdf-detail-table tr:last-child td {
        border-bottom: 0 !important;
    }


    /* =====================================================
       MATERIAL TABLE - COLUMN & CELL ALIGNMENT
       ===================================================== */

    .sr-document-pdf .material-table {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
    }

    .sr-document-pdf .material-table th,
    .sr-document-pdf .material-table td {
        box-sizing: border-box !important;
        vertical-align: middle !important;
        border: 1px solid #cbd5e1 !important;
    }

    .sr-document-pdf .material-table th {
        text-align: center !important;
        padding: 7px 3px !important;
        line-height: 1.3 !important;
    }

    .sr-document-pdf .material-table td:first-child,
    .sr-document-pdf .material-table td:nth-child(3) {
        text-align: center !important;
    }

    .sr-document-pdf .material-table td:nth-child(2) {
        text-align: left !important;
        padding-left: 7px !important;
    }

    .sr-document-pdf .material-table td:nth-child(n+4) {
        text-align: right !important;
        padding-right: 6px !important;
        white-space: nowrap !important;
    }

    /* =====================================================
       OTHER TABLES - CONSISTENT CELL ALIGNMENT
       ===================================================== */

    /* Approval cards */
    .sr-document-pdf .approval-card {
        vertical-align: top !important;
    }

    .sr-document-pdf .approval-card-field {
        min-height: 19px !important;
    }

    /* Goods Issue header */
    .sr-document-pdf .gi-header {
        table-layout: fixed !important;
    }

    .sr-document-pdf .gi-header td {
        width: 33.333% !important;
        vertical-align: middle !important;
    }

    /* Recipient confirmation */
    .sr-document-pdf .recipient-table {
        table-layout: fixed !important;
    }

    .sr-document-pdf .recipient-details {
        width: 65% !important;
    }

    .sr-document-pdf .signature-cell {
        width: 35% !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    /* Document control */
    .sr-document-pdf .verification-control-table {
        table-layout: fixed !important;
        width: 100% !important;
    }

    .sr-document-pdf .verification-control-table .verification-qr-cell {
        width: 11% !important;
    }

    .sr-document-pdf .verification-control-table td:not(.verification-qr-cell) {
        width: 29.67% !important;
        vertical-align: middle !important;
        text-align: center !important;
    }

</style>