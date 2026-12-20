@php
    $audits = $record?->audits ?? collect();

    $eventColors = [
        'CREATED' => 'background-color:#DBEAFE;color:#1D4ED8;',
        'UPDATED' => 'background-color:#FEF3C7;color:#B45309;',
        'SUBMITTED' => 'background-color:#E0E7FF;color:#4338CA;',
        'APPROVED' => 'background-color:#D1FAE5;color:#047857;',
        'REJECTED' => 'background-color:#FFE4E6;color:#BE123C;',
        'POSTED' => 'background-color:#DCFCE7;color:#15803D;',
        'CANCELLED' => 'background-color:#E5E7EB;color:#374151;',
    ];

    $eventDescriptions = [
        'CREATED' => 'Inventory Adjustment document created',
        'UPDATED' => 'Inventory Adjustment information updated',
        'SUBMITTED' => 'Document submitted for approval',
        'APPROVED' => 'Document approved',
        'REJECTED' => 'Document rejected',
        'POSTED' => 'Inventory stock successfully posted',
        'CANCELLED' => 'Document cancelled',
    ];

    /*
     * Convert JSON strings to arrays so audit data can be displayed
     * as readable field/value pairs instead of raw JSON.
     */
    $normalizeAuditValue = static function ($value) {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }

            return $value;
        }

        return $value;
    };

    $formatFieldLabel = static function ($field): string {
        return ucfirst(str_replace('_', ' ', (string) $field));
    };

    $formatValue = static function ($value): string {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            return json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ) ?: '-';
        }

        return (string) $value;
    };
@endphp

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

    {{-- NAVY SECTION HEADER --}}
    <div
        class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
        style="background-color:#142B49;"
    >
        <div>
            <h3 class="text-sm font-bold tracking-wide" style="color:#FFFFFF;">
                Immutable Audit History
            </h3>

            <p class="mt-1 text-xs" style="color:#D6E4F5;">
                Chronological record of Inventory Adjustment activities
            </p>
        </div>

        <div
            class="rounded-lg border px-3 py-2 text-xs font-semibold"
            style="color:#FFFFFF;background-color:rgba(255,255,255,.10);border-color:rgba(255,255,255,.25);"
        >
            {{ $audits->count() }} Audit Events
        </div>
    </div>

    @if ($audits->isEmpty())

        <div class="px-6 py-12 text-center">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                No audit history available.
            </p>
        </div>

    @else

        <div class="w-full overflow-x-auto">

            <table class="w-full min-w-[1100px] table-fixed border-collapse text-xs">

                <colgroup>
                    <col style="width:45px;">
                    <col style="width:155px;">
                    <col style="width:175px;">
                    <col style="width:180px;">
                    <col style="width:210px;">
                    <col style="width:210px;">
                    <col style="width:145px;">
                    <col style="width:180px;">
                </colgroup>

                <thead style="background-color:#10233D;color:#FFFFFF;">
                    <tr class="text-[10px] font-bold uppercase tracking-wide">
                        <th class="px-3 py-4 text-center">#</th>
                        <th class="px-3 py-4 text-left">Timestamp</th>
                        <th class="px-3 py-4 text-left">Event</th>
                        <th class="px-3 py-4 text-left">Field / Item</th>
                        <th class="px-3 py-4 text-left">Old Value</th>
                        <th class="px-3 py-4 text-left">New Value</th>
                        <th class="px-3 py-4 text-left">Performed By</th>
                        <th class="px-3 py-4 text-left">Reason</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                    @foreach ($audits as $audit)

                        @php
                            $event = strtoupper((string) $audit->event_type);

                            $timestamp = $audit->created_at
                                ? $audit->created_at
                                    ->timezone(config('app.timezone', 'Asia/Jakarta'))
                                    ->format('d M Y H:i:s')
                                : '-';

                            $oldValue = $normalizeAuditValue($audit->old_value);
                            $newValue = $normalizeAuditValue($audit->new_value);
                        @endphp

                        <tr class="{{ $loop->even ? 'bg-gray-50 dark:bg-gray-800/50' : 'bg-white dark:bg-gray-900' }} align-top hover:bg-blue-50/50 dark:hover:bg-gray-800">

                            <td class="px-3 py-4 text-center text-gray-500">
                                {{ $loop->iteration }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-4 font-medium tabular-nums text-gray-700 dark:text-gray-300">
                                {{ $timestamp }}
                            </td>

                            <td class="px-3 py-4">
                                <span
                                    class="inline-flex rounded-md px-2.5 py-1 text-[10px] font-bold"
                                    style="{{ $eventColors[$event] ?? 'background-color:#F3F4F6;color:#374151;' }}"
                                >
                                    {{ $event }}
                                </span>

                                <p class="mt-2 leading-relaxed text-gray-500 dark:text-gray-400">
                                    {{ $eventDescriptions[$event] ?? 'Inventory Adjustment activity' }}
                                </p>
                            </td>

                            <td class="break-words px-3 py-4 font-medium text-gray-700 dark:text-gray-200">
                                {{ $audit->field_name ? $formatFieldLabel($audit->field_name) : '-' }}

                                @if ($audit->inventory_adjustment_item_id)
                                    <div class="mt-2 text-[10px] text-gray-400">
                                        Item ID: {{ $audit->inventory_adjustment_item_id }}
                                    </div>
                                @endif
                            </td>

                            {{-- OLD VALUE --}}
                            <td class="break-words px-3 py-4 text-gray-600 dark:text-gray-300">

                                @if (is_array($oldValue))

                                    @forelse ($oldValue as $field => $value)
                                        <div class="mb-2 rounded-md border border-gray-200 bg-white px-2 py-2 dark:border-gray-700 dark:bg-gray-800">
                                            <div class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-gray-400">
                                                {{ is_string($field) ? $formatFieldLabel($field) : 'Value' }}
                                            </div>

                                            <div class="break-words font-medium text-gray-700 dark:text-gray-200">
                                                {{ $formatValue($value) }}
                                            </div>
                                        </div>
                                    @empty
                                        <span class="text-gray-400">-</span>
                                    @endforelse

                                @else
                                    <span class="break-words">{{ $formatValue($oldValue) }}</span>
                                @endif

                            </td>

                            {{-- NEW VALUE --}}
                            <td class="break-words px-3 py-4 text-gray-700 dark:text-gray-200">

                                @if (is_array($newValue))

                                    @forelse ($newValue as $field => $value)
                                        <div class="mb-2 rounded-md border border-gray-200 bg-white px-2 py-2 dark:border-gray-700 dark:bg-gray-800">
                                            <div class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-gray-400">
                                                {{ is_string($field) ? $formatFieldLabel($field) : 'Value' }}
                                            </div>

                                            <div class="break-words font-semibold text-gray-800 dark:text-gray-100">
                                                {{ $formatValue($value) }}
                                            </div>
                                        </div>
                                    @empty
                                        <span class="text-gray-400">-</span>
                                    @endforelse

                                @else
                                    <span class="break-words">{{ $formatValue($newValue) }}</span>
                                @endif

                            </td>

                            <td class="break-words px-3 py-4 font-medium text-gray-700 dark:text-gray-200">
                                {{ $audit->user?->name ?? 'System / User Unavailable' }}
                            </td>

                            <td class="break-words px-3 py-4 leading-relaxed text-gray-600 dark:text-gray-300">
                                {{ $audit->reason ?: '-' }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>
            </table>
        </div>

    @endif

    {{-- FOOTER --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-5 py-3 text-[11px] text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">

        <span>
            Audit records are displayed as recorded by the system.
        </span>

        <span class="font-semibold">
            Read Only · {{ $audits->count() }} Records
        </span>

    </div>
</div>
