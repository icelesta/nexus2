@php
    use App\Models\ApprovalTransaction;
    use App\Models\User;

    /*
    |--------------------------------------------------------------------------
    | PURCHASE ORDER APPROVAL HISTORY
    |--------------------------------------------------------------------------
    | UI standardized with Material Requisition Approval History.
    | Existing transaction source and approval data are preserved.
    */

    $transaction = ApprovalTransaction::query()
        ->where('document_type', 'PURCHASE_ORDER')
        ->where('document_id', $record->getKey())
        ->latest('id')
        ->with('steps')
        ->first();

    $steps = $transaction?->steps
        ?->sortBy('approval_level')
        ->values();
@endphp

<style>
    .po-approval-card {
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    .po-approval-titlebar {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 54px;
        padding: 9px 18px;
        background: linear-gradient(
            105deg,
            #102B55 0%,
            #173F7C 55%,
            #302F91 100%
        );
    }

    .po-approval-title-icon {
        display: flex;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255,255,255,.24);
        border-radius: 9px;
        background: rgba(255,255,255,.10);
        color: #fff;
    }

    .po-approval-title {
        margin: 0;
        color: #fff;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.35;
    }

    .po-approval-subtitle {
        margin-top: 2px;
        color: #DBEAFE;
        font-size: 11px;
        line-height: 1.35;
    }

    .po-approval-empty {
        padding: 22px 18px;
        color: #6B7280;
        font-size: 12px;
    }

    .po-approval-row {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        padding: 13px 16px;
        border-bottom: 1px solid #E5EAF1;
        background: #fff;
    }

    .po-approval-row:last-child {
        border-bottom: 0;
    }

    .po-approval-status-icon {
        display: flex;
        width: 30px;
        height: 30px;
        flex: 0 0 30px;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    .po-approval-level {
        width: 135px;
        flex: 0 0 135px;
    }

    .po-approval-level-title {
        color: #173F7C;
        font-size: 12px;
        font-weight: 800;
    }

    .po-approval-role {
        margin-top: 3px;
        color: #6B7280;
        font-size: 11px;
    }

    .po-approval-info {
        width: 145px;
        flex: 0 0 145px;
        padding-left: 12px;
        border-left: 1px solid #E5E7EB;
    }

    .po-approval-info-label {
        color: #9CA3AF;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .025em;
    }

    .po-approval-info-value {
        margin-top: 4px;
        color: #374151;
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .po-approval-remarks {
        min-width: 120px;
        flex: 1;
        padding-left: 12px;
        border-left: 1px solid #E5E7EB;
    }

    .po-approval-status {
        display: inline-flex;
        align-items: center;
        padding: 5px 10px;
        border: 1px solid;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        white-space: nowrap;
    }

    .po-approval-action {
        margin-top: 4px;
        color: #9CA3AF;
        font-size: 10px;
        text-align: right;
    }

    @media(max-width:767px) {
        .po-approval-row {
            align-items: flex-start;
            gap: 10px;
        }

        .po-approval-level {
            width: calc(100% - 45px);
            flex: 1 1 calc(100% - 45px);
        }

        .po-approval-info {
            width: calc(50% - 10px);
            flex: 1 1 calc(50% - 10px);
            padding-left: 0;
            border-left: 0;
        }

        .po-approval-remarks {
            min-width: 100%;
            flex: 1 1 100%;
            padding-left: 0;
            border-left: 0;
        }

        .po-approval-status-wrap {
            margin-left: auto;
        }
    }
</style>

<div class="po-approval-card po-edit-approval-card">

    {{-- SECTION HEADER --}}
    <div class="po-approval-titlebar">

        <div class="po-approval-title-icon">
            <x-heroicon-o-document-check
                style="width:24px;height:24px;color:#FFFFFF;"
            />
        </div>

        <div>
            <h2 class="po-approval-title">
                Approval History
            </h2>

            <div class="po-approval-subtitle">
                Approval activity and decision history for this Purchase Order.
            </div>
        </div>

    </div>

    @if (! $transaction)

        <div class="po-approval-empty">
            Approval has not been submitted yet.
        </div>

    @elseif ($steps->isEmpty())

        <div class="po-approval-empty">
            No approval steps available.
        </div>

    @else

        <div>
            @foreach ($steps as $step)

                @php
                    $status = strtoupper(
                        (string) ($step->status ?? 'PENDING')
                    );

                    $level = (int) $step->approval_level;

                    $roleName = filled($step->role_name)
                        ? $step->role_name
                        : 'Approver';

                    $approverName = '-';

                    if ($step->approved_by) {
                        $approverName = User::query()
                            ->whereKey($step->approved_by)
                            ->value('name') ?? '-';
                    } elseif ($status === 'PENDING') {
                        $approverName = 'Waiting for approval';
                    }

                    $actedAt = $step->acted_at
                        ? $step->acted_at
                            ->timezone(config('app.timezone'))
                            ->format('d M Y H:i')
                        : '-';

                    $statusConfig = match ($status) {
                        'APPROVED' => [
                            'label' => 'APPROVED',
                            'background' => '#DCFCE7',
                            'color' => '#15803D',
                            'border' => '#86EFAC',
                            'icon' => 'heroicon-o-check-circle',
                        ],

                        'REJECTED' => [
                            'label' => 'REJECTED',
                            'background' => '#FEE2E2',
                            'color' => '#B91C1C',
                            'border' => '#FCA5A5',
                            'icon' => 'heroicon-o-x-circle',
                        ],

                        default => [
                            'label' => 'PENDING',
                            'background' => '#FEF3C7',
                            'color' => '#B45309',
                            'border' => '#FCD34D',
                            'icon' => 'heroicon-o-clock',
                        ],
                    };
                @endphp

                <div
                    class="po-approval-row"
                    wire:key="po-approval-step-{{ $step->id }}"
                >

                    {{-- STATUS ICON --}}
                    <div
                        class="po-approval-status-icon"
                        style="
                            background:{{ $statusConfig['background'] }};
                            color:{{ $statusConfig['color'] }};
                        "
                    >
                        <x-dynamic-component
                            :component="$statusConfig['icon']"
                            style="width:17px;height:17px;"
                        />
                    </div>

                    {{-- APPROVAL LEVEL --}}
                    <div class="po-approval-level">

                        <div class="po-approval-level-title">
                            Approval Level {{ $level }}
                        </div>

                        <div class="po-approval-role">
                            {{ $roleName }}
                        </div>

                    </div>

                    {{-- DATE --}}
                    <div class="po-approval-info">

                        <div class="po-approval-info-label">
                            DATE
                        </div>

                        <div class="po-approval-info-value">
                            {{ $actedAt }}
                        </div>

                    </div>

                    {{-- APPROVER --}}
                    <div class="po-approval-info">

                        <div class="po-approval-info-label">
                            BY
                        </div>

                        <div class="po-approval-info-value">
                            {{ $approverName }}
                        </div>

                    </div>

                    {{-- REMARKS --}}
                    <div class="po-approval-remarks">

                        <div class="po-approval-info-label">
                            REMARKS
                        </div>

                        <div class="po-approval-info-value">
                            {{ filled($step->remarks) ? $step->remarks : '-' }}
                        </div>

                    </div>

                    {{-- STATUS BADGE --}}
                    <div class="po-approval-status-wrap">

                        <span
                            class="po-approval-status"
                            style="
                                background:{{ $statusConfig['background'] }};
                                color:{{ $statusConfig['color'] }};
                                border-color:{{ $statusConfig['border'] }};
                            "
                        >
                            {{ $statusConfig['label'] }}
                        </span>

                        @if ($step->action)
                            <div class="po-approval-action">
                                {{ $step->action }}
                            </div>
                        @endif

                    </div>

                </div>

            @endforeach
        </div>

    @endif

</div>