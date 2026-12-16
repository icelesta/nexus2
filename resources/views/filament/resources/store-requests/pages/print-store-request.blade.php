<x-filament-panels::page>
    @include('filament.resources.store-requests.pages.partials.print-store-request-content', [
        'record' => $this->getRecord(),
        'approvalTransaction' => $this->getApprovalTransaction(),
        'goodsIssues' => $this->getGoodsIssues(),
        'isApproved' => $this->isApproved(),
        'pdfMode' => false,
        'documentNumber' => $this->getDocumentNumber(),
        'documentDate' => $this->getDocumentDate(),
        'documentStatus' => $this->getDocumentStatus(),
    ])
</x-filament-panels::page>
