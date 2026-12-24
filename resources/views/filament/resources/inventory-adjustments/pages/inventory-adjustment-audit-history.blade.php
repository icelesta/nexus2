@php
    use Illuminate\Support\Facades\DB;

    /*
    |--------------------------------------------------------------------------
    | Immutable Inventory Adjustment Audit History
    |--------------------------------------------------------------------------
    | Presentation only. No audit records are modified.
    */

    $audits = $record?->audits ?? collect();

    $eventColors = [
        'CREATED'   => 'background-color:#DBEAFE;color:#1D4ED8;',
        'UPDATED'   => 'background-color:#FEF3C7;color:#92400E;',
        'SUBMITTED' => 'background-color:#E0E7FF;color:#4338CA;',
        'APPROVED'  => 'background-color:#D1FAE5;color:#047857;',
        'REJECTED'  => 'background-color:#FFE4E6;color:#BE123C;',
        'POSTED'    => 'background-color:#DCFCE7;color:#15803D;',
        'CANCELLED' => 'background-color:#E5E7EB;color:#374151;',
    ];

    $eventDescriptions = [
        'CREATED'   => 'Document or item created',
        'UPDATED'   => 'Document information updated',
        'SUBMITTED' => 'Document submitted for approval',
        'APPROVED'  => 'Document approved',
        'REJECTED'  => 'Document rejected',
        'POSTED'    => 'Inventory stock successfully posted',
        'CANCELLED' => 'Document cancelled',
    ];

    $fieldLabels = [
        'adjustment_no' => 'Adjustment Number',
        'company_id' => 'Company',
        'department_id' => 'Department',
        'cost_center_id' => 'Cost Center',
        'warehouse_id' => 'Warehouse',
        'item_id' => 'Inventory Item',
        'uom_id' => 'Unit of Measure',
        'allocation_journal_coa_id' => 'Allocation Journal Account',
        'adjustment_type' => 'Adjustment Type',
        'adjustment_date' => 'Adjustment Date',
        'valuation_method' => 'Valuation Method',
        'quantity' => 'Quantity',
        'unit_cost' => 'Unit Cost',
        'total_cost' => 'Total Cost',
        'qty_before' => 'Quantity Before',
        'qty_after' => 'Quantity After',
        'qty_on_hand' => 'Quantity on Hand',
        'qty_reserved' => 'Quantity Reserved',
        'qty_available' => 'Quantity Available',
        'average_cost' => 'Average Cost',
        'status' => 'Status',
        'remarks' => 'Remarks',
        'submitted_by' => 'Submitted By',
        'submitted_at' => 'Submitted At',
        'posted_by' => 'Posted By',
        'posted_at' => 'Posted At',
        'action' => 'Action',
    ];

    $normalizeAuditValue = static function ($value) {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $value;
    };

    /*
    |--------------------------------------------------------------------------
    | Collect all referenced master IDs first
    |--------------------------------------------------------------------------
    | This avoids running one database query for every audit row.
    */

    $idSets = [
        'company_id' => [],
        'department_id' => [],
        'cost_center_id' => [],
        'warehouse_id' => [],
        'item_id' => [],
        'uom_id' => [],
        'allocation_journal_coa_id' => [],
        'submitted_by' => [],
        'posted_by' => [],
        'user_id' => [],
    ];

    $collectIds = function ($values) use (&$collectIds, &$idSets) {
        if (! is_array($values)) {
            return;
        }

        foreach ($values as $key => $value) {
            if (isset($idSets[$key]) && is_scalar($value) && is_numeric($value)) {
                $idSets[$key][(int) $value] = (int) $value;
            }

            if (is_array($value)) {
                $collectIds($value);
            }
        }
    };

    foreach ($audits as $audit) {
        $collectIds($normalizeAuditValue($audit->old_value));
        $collectIds($normalizeAuditValue($audit->new_value));

        if ($audit->user_id) {
            $idSets['user_id'][(int) $audit->user_id] = (int) $audit->user_id;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Batch master lookups
    |--------------------------------------------------------------------------
    | Query Builder is intentionally used so historical soft-deleted master
    | records can still be resolved when they remain in the database.
    */

    $loadMaster = static function (
        string $table,
        array $ids,
        array $columns,
        callable $label
    ) {
        if (empty($ids)) {
            return collect();
        }

        return DB::table($table)
            ->whereIn('id', array_values($ids))
            ->get($columns)
            ->mapWithKeys(fn ($row) => [
                (int) $row->id => $label($row),
            ]);
    };

    $masterMaps = [
        'company_id' => $loadMaster(
            'companies',
            $idSets['company_id'],
            ['id', 'company_code', 'company_name'],
            fn ($row) => trim($row->company_code . ' - ' . $row->company_name, ' -')
        ),

        'department_id' => $loadMaster(
            'departments',
            $idSets['department_id'],
            ['id', 'department_code', 'department_name'],
            fn ($row) => trim($row->department_code . ' - ' . $row->department_name, ' -')
        ),

        'cost_center_id' => $loadMaster(
            'cost_centers',
            $idSets['cost_center_id'],
            ['id', 'cost_center_code', 'cost_center_name'],
            fn ($row) => trim($row->cost_center_code . ' - ' . $row->cost_center_name, ' -')
        ),

        'warehouse_id' => $loadMaster(
            'warehouses',
            $idSets['warehouse_id'],
            ['id', 'warehouse_code', 'warehouse_name'],
            fn ($row) => trim($row->warehouse_code . ' - ' . $row->warehouse_name, ' -')
        ),

        'item_id' => $loadMaster(
            'items',
            $idSets['item_id'],
            ['id', 'item_code', 'item_name'],
            fn ($row) => trim($row->item_code . ' - ' . $row->item_name, ' -')
        ),

        'uom_id' => $loadMaster(
            'uoms',
            $idSets['uom_id'],
            ['id', 'uom_code', 'uom_name'],
            fn ($row) => trim($row->uom_code . ' - ' . $row->uom_name, ' -')
        ),

        'allocation_journal_coa_id' => $loadMaster(
            'chart_of_accounts',
            $idSets['allocation_journal_coa_id'],
            ['id', 'account_code', 'account_name'],
            fn ($row) => trim($row->account_code . ' - ' . $row->account_name, ' -')
        ),
    ];

    $userIds = array_unique(array_merge(
        array_values($idSets['submitted_by']),
        array_values($idSets['posted_by']),
        array_values($idSets['user_id'])
    ));

    $userMap = empty($userIds)
        ? collect()
        : DB::table('users')
            ->whereIn('id', $userIds)
            ->pluck('name', 'id');

    /*
    |--------------------------------------------------------------------------
    | Display helpers
    |--------------------------------------------------------------------------
    */

    $formatFieldLabel = static function ($field) use ($fieldLabels): string {
        return $fieldLabels[$field]
            ?? ucwords(str_replace('_', ' ', (string) $field));
    };

    $resolveValue = static function ($field, $value) use (
        $masterMaps,
        $userMap
    ): string {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($field, [
            'submitted_by',
            'posted_by',
            'user_id',
        ], true)) {
            $name = $userMap->get((int) $value);

            return $name
                ?: 'User record unavailable (reference: ' . $value . ')';
        }

        if (isset($masterMaps[$field])) {
            $name = $masterMaps[$field]->get((int) $value);

            return $name
                ?: 'Master record unavailable (reference: ' . $value . ')';
        }

        if ($field === 'action' && $value === 'REPLACED_IN_DRAFT') {
            return 'Replaced in Draft';
        }

        if ($field === 'adjustment_type') {
            return match (strtoupper((string) $value)) {
                'INCREASE' => 'Increase (+)',
                'DECREASE' => 'Decrease (-)',
                default => (string) $value,
            };
        }

        if ($field === 'status') {
            return ucwords(str_replace('_', ' ', (string) $value));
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

    $formatAuditValue = static function ($value) use (
        $normalizeAuditValue,
        $resolveValue,
        $formatFieldLabel
    ): array {
        $value = $normalizeAuditValue($value);

        if (is_array($value)) {
            $entries = [];

            foreach ($value as $field => $itemValue) {
                $label = is_string($field)
                    ? $formatFieldLabel($field)
                    : 'Value';

                $display = is_string($field)
                    ? $resolveValue($field, $itemValue)
                    : $resolveValue('', $itemValue);

                $entries[] = [
                    'label' => $label,
                    'value' => $display,
                ];
            }

            return $entries;
        }

        if ($value === null || $value === '') {
            return [];
        }

        return [[
            'label' => 'Value',
            'value' => $resolveValue('', $value),
        ]];
    };

    $eventDescriptions['APPROVED'] = 'Document approval completed';
@endphp

<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

    {{-- HEADER --}}
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
         style="background:#142B49;">

        <div>
            <h3 class="text-sm font-bold tracking-wide text-white">
                Immutable Audit History
            </h3>

            <p class="mt-1 text-xs" style="color:#D6E4F5;">
                Complete chronological record of Inventory Adjustment activities
            </p>
        </div>

        <div class="rounded-md border px-3 py-1.5 text-xs font-semibold text-white"
             style="background:rgba(255,255,255,.10);border-color:rgba(255,255,255,.25);">
            {{ $audits->count() }} Events
        </div>
    </div>

    @if ($audits->isEmpty())

        <div class="px-6 py-12 text-center">
            <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                No audit history available
            </div>
            <p class="mt-1 text-xs text-gray-400">
                No recorded activity is available for this document.
            </p>
        </div>

    @else

        <div class="w-full overflow-x-auto">

            <table class="w-full min-w-[1150px] table-fixed border-collapse text-xs">

                <colgroup>
                    <col style="width:42px;">
                    <col style="width:145px;">
                    <col style="width:145px;">
                    <col style="width:190px;">
                    <col style="width:220px;">
                    <col style="width:220px;">
                    <col style="width:135px;">
                    <col style="width:170px;">
                </colgroup>

                <thead style="background:#10233D;color:#FFFFFF;">
                    <tr class="text-[10px] font-bold uppercase tracking-wider">
                        <th class="px-3 py-3 text-center">#</th>
                        <th class="px-3 py-3 text-left">Timestamp</th>
                        <th class="px-3 py-3 text-left">Event</th>
                        <th class="px-3 py-3 text-left">Document / Item</th>
                        <th class="px-3 py-3 text-left">Old Value</th>
                        <th class="px-3 py-3 text-left">New Value</th>
                        <th class="px-3 py-3 text-left">Performed By</th>
                        <th class="px-3 py-3 text-left">Reason</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">

                    @foreach ($audits as $audit)

                        @php
                            $event = strtoupper((string) $audit->event_type);

                            $oldEntries = $formatAuditValue($audit->old_value);
                            $newEntries = $formatAuditValue($audit->new_value);

                            $oldData = $normalizeAuditValue($audit->old_value);
                            $newData = $normalizeAuditValue($audit->new_value);

                            $timestamp = $audit->created_at
                                ? $audit->created_at
                                    ->timezone(config('app.timezone', 'Asia/Jakarta'))
                                    ->format('d M Y H:i:s')
                                : '-';

                            $documentNo = is_array($newData)
                                ? ($newData['adjustment_no'] ?? null)
                                : null;

                            $itemId = null;

                            if (is_array($newData) && isset($newData['item_id'])) {
                                $itemId = (int) $newData['item_id'];
                            } elseif (is_array($oldData) && isset($oldData['item_id'])) {
                                $itemId = (int) $oldData['item_id'];
                            }

                            $itemName = $itemId
                                ? ($masterMaps['item_id']->get($itemId)
                                    ?? 'Item record unavailable (reference: ' . $itemId . ')')
                                : null;

                            $actorId = null;

                            if (is_array($newData)) {
                                $actorId = $newData['submitted_by']
                                    ?? $newData['posted_by']
                                    ?? null;
                            }

                            $actorName = $audit->user?->name
                                ?? ($actorId ? $userMap->get((int) $actorId) : null)
                                ?? ($audit->user_id
                                    ? $userMap->get((int) $audit->user_id)
                                    : null)
                                ?? 'System / User Unavailable';

                            $documentLabel = $documentNo
                                ?: ($itemName ?: '-');

                            $description = $eventDescriptions[$event]
                                ?? 'Inventory Adjustment activity';
                        @endphp

                        <tr class="{{ $loop->even ? 'bg-gray-50/70 dark:bg-gray-800/40' : 'bg-white dark:bg-gray-900' }} align-top transition-colors hover:bg-blue-50/50 dark:hover:bg-gray-800">

                            <td class="px-3 py-3 text-center tabular-nums text-gray-400">
                                {{ $loop->iteration }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-3 font-medium tabular-nums text-gray-600 dark:text-gray-300">
                                {{ $timestamp }}
                            </td>

                            <td class="px-3 py-3">
                                <span class="inline-flex rounded px-2 py-1 text-[10px] font-bold tracking-wide"
                                      style="{{ $eventColors[$event] ?? 'background:#F3F4F6;color:#374151;' }}">
                                    {{ $event }}
                                </span>

                                <p class="mt-1.5 leading-relaxed text-[10px] text-gray-500 dark:text-gray-400">
                                    {{ $description }}
                                </p>
                            </td>

                            <td class="break-words px-3 py-3">
                                @if ($documentNo)
                                    <div class="font-semibold text-gray-800 dark:text-gray-100">
                                        {{ $documentNo }}
                                    </div>
                                @endif

                                @if ($itemName)
                                    <div class="{{ $documentNo ? 'mt-1' : '' }} leading-relaxed text-gray-600 dark:text-gray-300">
                                        {{ $itemName }}
                                    </div>
                                @endif

                                @if (! $documentNo && ! $itemName)
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- OLD VALUE --}}
                            <td class="break-words px-3 py-3">
                                @forelse ($oldEntries as $entry)
                                    <div class="mb-1.5 last:mb-0">
                                        <div class="text-[9px] font-semibold uppercase tracking-wide text-gray-400">
                                            {{ $entry['label'] }}
                                        </div>
                                        <div class="mt-0.5 leading-relaxed text-gray-600 dark:text-gray-300">
                                            {{ $entry['value'] }}
                                        </div>
                                    </div>
                                @empty
                                    <span class="text-gray-300 dark:text-gray-600">—</span>
                                @endforelse
                            </td>

                            {{-- NEW VALUE --}}
                            <td class="break-words px-3 py-3">
                                @forelse ($newEntries as $entry)
                                    <div class="mb-1.5 last:mb-0">
                                        <div class="text-[9px] font-semibold uppercase tracking-wide text-gray-400">
                                            {{ $entry['label'] }}
                                        </div>
                                        <div class="mt-0.5 font-medium leading-relaxed text-gray-800 dark:text-gray-100">
                                            {{ $entry['value'] }}
                                        </div>
                                    </div>
                                @empty
                                    <span class="text-gray-300 dark:text-gray-600">—</span>
                                @endforelse
                            </td>

                            <td class="break-words px-3 py-3 font-medium text-gray-700 dark:text-gray-200">
                                {{ $actorName }}
                            </td>

                            <td class="break-words px-3 py-3 leading-relaxed text-gray-500 dark:text-gray-400">
                                {{ $audit->reason ?: '-' }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>
            </table>
        </div>

    @endif

    {{-- FOOTER --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 bg-gray-50 px-5 py-3 text-[10px] text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">

        <span>
            Audit records are read-only and displayed from their original recorded values.
        </span>

        <span class="font-semibold">
            READ ONLY · {{ $audits->count() }} RECORDS
        </span>

    </div>
</div>