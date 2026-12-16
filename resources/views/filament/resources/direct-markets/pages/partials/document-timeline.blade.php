@php
    $timeline = $record
        ? app(\App\Services\Purchasing\DocumentTimelineService::class)
            ->forDirectMarket($record)
        : [
            'document_no' => null,
            'events' => [],
            'has_events' => false,
        ];
@endphp

@include('components.purchasing.document-timeline', [
    'timeline' => $timeline,
])