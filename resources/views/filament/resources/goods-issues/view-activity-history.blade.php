@php
    $audits = $record->audits()
        ->with([
            'user',
            'goodsIssueItem.item',
            'goodsIssueItem.uom',
            'goodsIssueItem.storeRequestItem.item',
            'goodsIssueItem.storeRequestItem.uom',
            'goodsIssue.storeRequest',
            'goodsIssue.warehouse.branch',
            'goodsIssue.department',
        ])
        ->orderBy('created_at')
        ->orderBy('id')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | Decode audit payload
    |--------------------------------------------------------------------------
    */
    $decodeAuditPayload = function ($value): array {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            return (array) $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return is_array($decoded)
                    ? $decoded
                    : ['value' => $decoded];
            }

            return ['value' => $value];
        }

        return ['value' => $value];
    };

    /*
    |--------------------------------------------------------------------------
    | Resolve database IDs into business names
    |--------------------------------------------------------------------------
    */
    $resolveAuditValue = function (
        string $key,
        mixed $value,
        $audit
    ): ?string {
        $goodsIssue = $audit->goodsIssue;
        $giItem = $audit->goodsIssueItem;
        $srItem = $giItem?->storeRequestItem;

        $item = $giItem?->item ?? $srItem?->item;
        $uom = $giItem?->uom ?? $srItem?->uom;

        return match ($key) {
            'store_request_id' =>
                $goodsIssue?->storeRequest?->sr_no,

            'warehouse_id' =>
                $goodsIssue?->warehouse?->warehouse_name,

            'branch_id' =>
                $goodsIssue?->warehouse?->branch?->branch_name,

            'department_id' =>
                $goodsIssue?->department?->department_name,

            'item_id',
            'store_request_item_id' =>
                $item
                    ? trim(
                        ($item->item_code ?? '') . ' - ' .
                        ($item->item_name ?? '')
                    )
                    : null,

            'uom_id' =>
                $uom?->uom_code ?? $uom?->uom_name,

            default => null,
        };
    };

    /*
    |--------------------------------------------------------------------------
    | Prepare audit values
    |--------------------------------------------------------------------------
    */
    $prepareAuditValues = function (
        array $values,
        $audit
    ) use ($resolveAuditValue): array {
        $result = [];

        $hiddenKeys = [
            'id',
            'actor_id',
            'user_id',
            'created_by',
            'updated_by',
            'deleted_by',
            'completed_by',
            'cancelled_by',
            'goods_issue_id',
            'goods_issue_item_id',
        ];

        // When item_id exists, suppress the duplicate
        // store_request_item_id representation.
        $hasItemId = array_key_exists('item_id', $values);

        foreach ($values as $key => $value) {
            $key = (string) $key;

            if (in_array($key, $hiddenKeys, true)) {
                continue;
            }

            if (
                $key === 'store_request_item_id'
                && $hasItemId
            ) {
                continue;
            }

            if (str_ends_with($key, '_id')) {
                $resolved = $resolveAuditValue(
                    $key,
                    $value,
                    $audit
                );

                if (filled($resolved)) {
                    $result[$key] = $resolved;
                }

                // Never expose unresolved database IDs.
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    };

    /*
    |--------------------------------------------------------------------------
    | Human-readable field labels
    |--------------------------------------------------------------------------
    */
    $formatAuditKey = function (string $key): string {
        $labels = [
            'gi_no' => 'GI Number',
            'store_request_id' => 'Source Store Request',
            'warehouse_id' => 'Warehouse',
            'branch_id' => 'Branch',
            'department_id' => 'Department',
            'item_id' => 'Item',
            'store_request_item_id' => 'Item',
            'uom_id' => 'Unit of Measure',
            'issue_qty' => 'Issue Quantity',
            'request_qty' => 'Request Quantity',
            'issued_qty' => 'Previously Issued',
            'outstanding_qty' => 'Outstanding Quantity',
            'status' => 'Status',
            'remarks' => 'Remarks',
            'cancellation_reason' => 'Cancellation Reason',
        ];

        return $labels[$key] ?? str($key)
            ->replace('_', ' ')
            ->title()
            ->toString();
    };

    /*
    |--------------------------------------------------------------------------
    | Format display values
    |--------------------------------------------------------------------------
    */
    $formatAuditScalar = function ($value): string {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_numeric($value)) {
            $number = (float) $value;

            return number_format(
                $number,
                fmod($number, 1.0) === 0.0 ? 0 : 4,
                '.',
                ','
            );
        }

        if (is_array($value) || is_object($value)) {
            return json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ) ?: '-';
        }

        return (string) $value;
    };

    /*
    |--------------------------------------------------------------------------
    | Event presentation
    |--------------------------------------------------------------------------
    */
    $eventPresentation = function (string $event): array {
        return match (strtoupper($event)) {
            'CREATED' => [
                'label' => 'Created',
                'color' => 'success',
            ],
            'UPDATED' => [
                'label' => 'Updated',
                'color' => 'info',
            ],
            'ITEM_ADDED' => [
                'label' => 'Item Added',
                'color' => 'success',
            ],
            'ITEM_UPDATED' => [
                'label' => 'Item Updated',
                'color' => 'info',
            ],
            'ITEM_REMOVED' => [
                'label' => 'Item Removed',
                'color' => 'danger',
            ],
            'COMPLETED' => [
                'label' => 'Completed',
                'color' => 'success',
            ],
            'CANCELLED' => [
                'label' => 'Cancelled',
                'color' => 'danger',
            ],
            default => [
                'label' => str($event)
                    ->replace('_', ' ')
                    ->title()
                    ->toString(),
                'color' => 'gray',
            ],
        };
    };
@endphp

<x-filament::section>
    <x-slot name="heading">
        Activity History
    </x-slot>

    <x-slot name="description">
        Chronological record of all Goods Issue activities and changes.
    </x-slot>

    <div class="space-y-4">

        @forelse ($audits as $audit)

            @php
                $presentation = $eventPresentation($audit->event_type);

                $oldValues = $prepareAuditValues(
                    $decodeAuditPayload($audit->old_value),
                    $audit
                );

                $newValues = $prepareAuditValues(
                    $decodeAuditPayload($audit->new_value),
                    $audit
                );

                $metadata = $prepareAuditValues(
                    $decodeAuditPayload($audit->metadata),
                    $audit
                );
            @endphp

            <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

                {{-- HEADER --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">

                    <div class="flex items-center gap-3">

                        <span
                            @class([
                                'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold uppercase tracking-wide',
                                'bg-success-50 text-success-700 dark:bg-success-400/10 dark:text-success-400' => $presentation['color'] === 'success',
                                'bg-info-50 text-info-700 dark:bg-info-400/10 dark:text-info-400' => $presentation['color'] === 'info',
                                'bg-danger-50 text-danger-700 dark:bg-danger-400/10 dark:text-danger-400' => $presentation['color'] === 'danger',
                                'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' => $presentation['color'] === 'gray',
                            ])
                        >
                            {{ $presentation['label'] }}
                        </span>

                        @if ($audit->goods_issue_item_id)
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                Goods Issue Item
                            </span>
                        @endif

                    </div>

                    <time class="text-xs font-medium text-gray-500 dark:text-gray-400">
                        {{ $audit->created_at?->format('d M Y, H:i:s') ?? '-' }}
                    </time>

                </div>

                {{-- USER AND REASON --}}
                <div class="space-y-2 px-5 py-4">

                    <div class="flex items-center gap-2 text-sm">

                        <x-filament::icon
                            icon="heroicon-o-user-circle"
                            class="h-5 w-5 text-gray-400"
                        />

                        <span class="font-semibold text-gray-900 dark:text-white">
                            {{ $audit->user?->name ?? 'System' }}
                        </span>

                    </div>

                    @if ($audit->reason)
                        <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                            {{ $audit->reason }}
                        </p>
                    @endif

                    @if ($audit->field_name)
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            Changed Field:
                            <span class="font-medium text-gray-700 dark:text-gray-300">
                                {{ $formatAuditKey($audit->field_name) }}
                            </span>
                        </div>
                    @endif

                </div>

                {{-- PREVIOUS AND NEW VALUES --}}
                @if (count($oldValues) || count($newValues))

                    <div class="grid grid-cols-1 gap-3 px-5 pb-5 md:grid-cols-2">

                        {{-- PREVIOUS VALUE --}}
                        <div class="rounded-lg border border-gray-200 bg-gray-50/80 p-4 dark:border-gray-700 dark:bg-gray-800/50">

                            <div class="mb-3 flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-gray-400"></span>

                                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Previous Value
                                </span>
                            </div>

                            @forelse ($oldValues as $key => $value)
                                <div class="flex flex-wrap justify-between gap-2 border-b border-gray-200/70 py-2 last:border-0 dark:border-gray-700">

                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $formatAuditKey($key) }}
                                    </span>

                                    <span class="max-w-[65%] break-words text-right text-sm font-medium text-gray-700 dark:text-gray-200">
                                        {{ $formatAuditScalar($value) }}
                                    </span>

                                </div>
                            @empty
                                <p class="text-sm text-gray-400">
                                    No previous value
                                </p>
                            @endforelse

                        </div>

                        {{-- NEW VALUE --}}
                        <div class="rounded-lg border border-primary-200 bg-primary-50/40 p-4 dark:border-primary-900 dark:bg-primary-950/20">

                            <div class="mb-3 flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-primary-500"></span>

                                <span class="text-xs font-semibold uppercase tracking-wider text-primary-700 dark:text-primary-400">
                                    New Value
                                </span>
                            </div>

                            @forelse ($newValues as $key => $value)
                                <div class="flex flex-wrap justify-between gap-2 border-b border-primary-100 py-2 last:border-0 dark:border-primary-900/50">

                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $formatAuditKey($key) }}
                                    </span>

                                    <span class="max-w-[65%] break-words text-right text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $formatAuditScalar($value) }}
                                    </span>

                                </div>
                            @empty
                                <p class="text-sm text-gray-400">
                                    No new value
                                </p>
                            @endforelse

                        </div>

                    </div>

                @endif

                {{-- ADDITIONAL DETAILS --}}
                @if (count($metadata))

                    <div class="border-t border-gray-100 px-5 py-3 dark:border-gray-800">

                        <details class="group">

                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-medium text-primary-600 hover:text-primary-700 dark:text-primary-400">

                                <span class="flex items-center gap-2">
                                    <x-filament::icon
                                        icon="heroicon-o-information-circle"
                                        class="h-4 w-4"
                                    />
                                    Additional Details
                                </span>

                                <x-filament::icon
                                    icon="heroicon-o-chevron-down"
                                    class="h-4 w-4 transition-transform group-open:rotate-180"
                                />

                            </summary>

                            <div class="mt-3 rounded-lg bg-gray-50 p-4 dark:bg-gray-800/60">

                                @foreach ($metadata as $key => $value)
                                    <div class="flex flex-wrap justify-between gap-3 border-b border-gray-200 py-2 last:border-0 dark:border-gray-700">

                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $formatAuditKey($key) }}
                                        </span>

                                        <span class="max-w-[70%] break-words text-right text-sm text-gray-700 dark:text-gray-200">
                                            {{ $formatAuditScalar($value) }}
                                        </span>

                                    </div>
                                @endforeach

                            </div>

                        </details>

                    </div>

                @endif

            </article>

        @empty

            <div class="rounded-xl border border-dashed border-gray-300 px-6 py-10 text-center dark:border-gray-700">

                <x-filament::icon
                    icon="heroicon-o-clipboard-document-list"
                    class="mx-auto mb-3 h-10 w-10 text-gray-400"
                />

                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    No Activity History
                </p>

                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    No recorded activity is available for this Goods Issue.
                </p>

            </div>

        @endforelse

    </div>
</x-filament::section>