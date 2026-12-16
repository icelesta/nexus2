<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests\Pages;

use App\Filament\Resources\StoreRequests\StoreRequestResource;
use App\Models\ApprovalTransaction;
use App\Models\GoodsIssue;
use App\Models\StoreRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class PrintStoreRequest extends Page
{
    use InteractsWithRecord;

    protected static string $resource =
        StoreRequestResource::class;

    protected string $view =
        'filament.resources.store-requests.pages.print-store-request';

    protected $queryString = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        Gate::authorize('view', $this->record);

        $this->loadStoreRequestData();
    }

    protected function loadStoreRequestData(): void
    {
        $this->record->load([
            'company',
            'department',
            'warehouse',
            'allocationJournalCoa',
            'requester',
            'createdBy',
            'items.item',
            'items.uom',
        ]);
    }

    public function getTitle(): string
    {
        return (string) ($this->record->sr_no ?? 'Store Request');
    }

    public function getHeading(): string
    {
        return 'Store Request';
    }

    public function getBreadcrumb(): string
    {
        return 'Print Preview';
    }

    public function getRecord(): Model
    {
        return $this->record;
    }

    public function getDocumentNumber(): string
    {
        return (string) ($this->record->sr_no ?? '-');
    }

    public function getDocumentDate(): string
    {
        return $this->record->sr_date?->format('d M Y') ?? '-';
    }

    public function getDocumentStatus(): string
    {
        return strtoupper((string) ($this->record->status ?? '-'));
    }

    public function getApprovalTransaction(): ?ApprovalTransaction
    {
        return ApprovalTransaction::query()
            ->with([
                'creator',
                'steps.approver',
                'steps.role',
            ])
            ->where('document_type', 'STORE_REQUEST')
            ->where('document_id', $this->record->getKey())
            ->latest('id')
            ->first();
    }

    public function getGoodsIssues()
    {
        return GoodsIssue::query()
            ->with([
                'items.item',
                'items.uom',
                'completedBy',
            ])
            ->where('store_request_id', $this->record->getKey())
            ->orderBy('gi_date')
            ->orderBy('id')
            ->get();
    }

    public function isApproved(): bool
    {
        return in_array(
            $this->record->status,
            [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
                StoreRequest::STATUS_COMPLETED,
            ],
            true,
        );
    }

    public function exportPdf(): Response
    {
        Gate::authorize('view', $this->record);

        $record = $this->record->fresh();

        abort_unless($record, 404);

        $record->load([
            'company',
            'department',
            'warehouse.branch',
            'allocationJournalCoa',
            'requester',
            'createdBy',
            'items.item',
            'items.uom',
        ]);

        $isApproved = in_array(
            $record->status,
            [
                StoreRequest::STATUS_APPROVED,
                StoreRequest::STATUS_PARTIALLY_ISSUED,
                StoreRequest::STATUS_COMPLETED,
            ],
            true,
        );

        $approvalTransaction = ApprovalTransaction::query()
            ->with([
                'creator',
                'steps.approver',
                'steps.role',
            ])
            ->where('document_type', 'STORE_REQUEST')
            ->where('document_id', $record->getKey())
            ->latest('id')
            ->first();

        $goodsIssues = GoodsIssue::query()
            ->with([
                'items.item',
                'items.uom',
                'completedBy',
            ])
            ->where('store_request_id', $record->getKey())
            ->orderBy('gi_date')
            ->orderBy('id')
            ->get();

        $documentNumber = (string) ($record->sr_no ?? '-');
        $documentDate = $record->sr_date?->format('d M Y') ?? '-';
        $documentStatus = strtoupper((string) ($record->status ?? '-'));

        $pdf = Pdf::loadView(
            'filament.resources.store-requests.pages.partials.print-store-request-content',
            [
                'record' => $record,
                'approvalTransaction' => $approvalTransaction,
                'goodsIssues' => $goodsIssues,
                'isApproved' => $isApproved,
                'pdfMode' => true,
                'documentNumber' => $documentNumber,
                'documentDate' => $documentDate,
                'documentStatus' => $documentStatus,
            ]
        );

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download(
            $this->sanitizePdfFilename($documentNumber . '.pdf')
        );
    }


    protected function sanitizePdfFilename(string $filename): string
    {
        $filename = preg_replace(
            '/[^\pL\pN\-_\.]+/u',
            '-',
            $filename
        ) ?? 'store-request.pdf';

        return trim($filename, '-');
    }
}