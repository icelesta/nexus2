@php
    $audits = $audits ?? collect();

    $labels = [
        'sr_no' => 'SR Number',
        'company_id' => 'Company Name',
        'department_id' => 'Department Name',
        'warehouse_id' => 'Warehouse Name',
        'requester_id' => 'Requester Name',
        'required_date' => 'Required Date',
        'sr_date' => 'SR Date',
        'priority' => 'Priority',
        'purpose' => 'Purpose',
        'status' => 'Status',
        'item_id' => 'Item Name',
        'uom_id' => 'UOM',
        'request_qty' => 'Requested Qty',
        'available_qty_snapshot' => 'Available Snapshot',
        'issued_qty' => 'Issued Qty',
        'remarks' => 'Remarks',
    ];

    $eventLabels = [
        'CREATED' => 'Store Request Created',
        'UPDATED' => 'Store Request Updated',
        'ITEM_CREATED' => 'Item Added',
        'ITEM_UPDATED' => 'Item Updated',
        'ITEM_DELETED' => 'Item Removed',
        'SUBMITTED' => 'Submitted for Approval',
        'APPROVED' => 'Store Request Approved',
        'REJECTED' => 'Store Request Rejected',
        'CANCELLED' => 'Store Request Cancelled',
        'STOCK_RESERVED' => 'Stock Reserved',
        'STOCK_RESERVATION_RELEASED' => 'Stock Reservation Released',
    ];

    $normalizeValues = static function ($value): array {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            return ['value' => $value];
        }

        if (is_object($value)) {
            return (array) $value;
        }

        return is_array($value) ? $value : ['value' => $value];
    };

    $formatValue = static function ($value, string $key = '', $audit = null): string {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($key, [
            'request_qty',
            'available_qty_snapshot',
            'issued_qty',
        ], true)) {
            return rtrim(
                rtrim(number_format((float) $value, 4, '.', ','), '0'),
                '.'
            );
        }

        $storeRequest = $audit->storeRequest;
        $storeRequestItem = $audit->storeRequestItem;

        return match ($key) {
            'company_id' =>
                $storeRequest?->company?->company_name ?? "ID: {$value}",

            'department_id' =>
                $storeRequest?->department?->department_name ?? "ID: {$value}",

            'warehouse_id' =>
                $storeRequest?->warehouse?->warehouse_name ?? "ID: {$value}",

            'requester_id' =>
                $storeRequest?->requester?->name ?? "ID: {$value}",

            'item_id' =>
                $storeRequestItem?->item?->item_name ?? "ID: {$value}",

            'uom_id' =>
                $storeRequestItem?->uom?->uom_code
                    ?? $storeRequestItem?->uom?->uom_name
                    ?? "ID: {$value}",

            default => match (true) {
                is_bool($value) => $value ? 'Yes' : 'No',
                is_array($value), is_object($value) =>
                    json_encode($value, JSON_UNESCAPED_UNICODE),
                default => (string) $value,
            },
        };
    };
@endphp

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
        <div>
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                Activity History
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Store Request activity and audit records.
            </p>
        </div>

        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            {{ $audits->count() }} Activities
        </span>
    </div>

    {{-- Timeline --}}
    @if ($audits->isNotEmpty())
        <div class="px-5 py-5">
            <div class="relative ml-2 border-l border-gray-200 dark:border-gray-700">

                @foreach ($audits as $audit)
                    @php
                        $oldValues = $audit->old_value !== null
                            ? $normalizeValues($audit->old_value)
                            : [];

                        $newValues = $audit->new_value !== null
                            ? $normalizeValues($audit->new_value)
                            : [];

                        $eventType = strtoupper((string) $audit->event_type);

                        $eventTitle = $eventLabels[$eventType]
                            ?? str($eventType)->replace('_', ' ')->title()->toString();

                        $hasDetails = $oldValues !== [] || $newValues !== [];

                        $summaryValues = $newValues ?: $oldValues;

                        $summaryText = match ($eventType) {
                            'CREATED' => $summaryValues['sr_no'] ?? null,
                            'ITEM_CREATED', 'ITEM_UPDATED' => isset($summaryValues['request_qty'])
                                ? 'Requested Qty: ' . $formatValue($summaryValues['request_qty'], 'request_qty')
                                : null,
                            default => null,
                        };
                    @endphp

                    <div class="relative pb-7 pl-7 last:pb-0">

                        {{-- Timeline Marker --}}
                        <span class="absolute -left-[7px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-primary-500 ring-2 ring-primary-100 dark:border-gray-900 dark:ring-primary-900">
                        </span>

                        {{-- Activity Header --}}
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ $eventTitle }}
                                </h4>

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $audit->user?->name ?? 'System' }}
                                </p>
                            </div>

                            <time class="shrink-0 text-xs tabular-nums text-gray-400 dark:text-gray-500">
                                {{ $audit->created_at?->format('d M Y, H:i:s') ?? '-' }}
                            </time>
                        </div>

                        {{-- Short Summary --}}
                        @if ($summaryText)
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                {{ $summaryText }}
                            </p>
                        @endif

                        @if ($audit->reason)
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                <span class="font-medium">Reason:</span>
                                {{ $audit->reason }}
                            </p>
                        @endif

                        {{-- Expandable Details --}}
                        @if ($hasDetails)
                            <details class="group mt-3">
                                <summary class="inline-flex cursor-pointer list-none items-center gap-2 text-xs font-medium text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300">
                                    <span>View details</span>
                                    <svg
                                        class="h-3.5 w-3.5 transition-transform group-open:rotate-180"
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/>
                                    </svg>
                                </summary>

                                <div class="mt-3 grid gap-3 md:grid-cols-2">

                                    {{-- Before --}}
                                    @if ($oldValues !== [])
                                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                            <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                                                Before
                                            </p>

                                            <dl class="space-y-2">
                                                @foreach ($oldValues as $key => $value)
                                                    <div class="flex flex-wrap justify-between gap-2 text-sm">
                                                        <dt class="text-gray-500 dark:text-gray-400">
                                                            {{ $labels[$key] ?? str((string) $key)->replace('_', ' ')->title() }}
                                                        </dt>

                                                        <dd class="max-w-[65%] break-words text-right font-medium text-gray-800 dark:text-gray-200">
                                                            {{ $formatValue($value, (string) $key, $audit) }}
                                                        </dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </div>
                                    @endif

                                    {{-- After --}}
                                    @if ($newValues !== [])
                                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                            <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                                                After
                                            </p>

                                            <dl class="space-y-2">
                                                @foreach ($newValues as $key => $value)
                                                    <div class="flex flex-wrap justify-between gap-2 text-sm">
                                                        <dt class="text-gray-500 dark:text-gray-400">
                                                            {{ $labels[$key] ?? str((string) $key)->replace('_', ' ')->title() }}
                                                        </dt>

                                                        <dd class="max-w-[65%] break-words text-right font-medium text-gray-800 dark:text-gray-200">
                                                            {{ $formatValue($value, (string) $key, $audit) }}
                                                        </dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </div>
                                    @endif

                                </div>
                            </details>
                        @endif

                    </div>
                @endforeach

            </div>
        </div>
    @else
        <div class="px-5 py-10 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No activity records available.
            </p>
        </div>
    @endif
</div>