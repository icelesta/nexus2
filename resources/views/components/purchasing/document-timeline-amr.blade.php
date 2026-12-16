@php
    $timelineEvents = collect($timeline['events'] ?? [])->values();

    $milestoneIcons = [
        'MR Approval Level 1' => 'heroicon-o-check-badge',
        'DM Approval Level 1' => 'heroicon-o-check-badge',
        'ADM Document Created' => 'heroicon-o-document',
        'ADM Approval Level 2' => 'heroicon-o-check-badge',
        'AMR Document Created' => 'heroicon-o-document',
        'PO Generate' => 'heroicon-o-document-text',
        'RR Partial Received' => 'heroicon-o-cube',
        'RR Close' => 'heroicon-o-flag',
    ];
@endphp

<div
    style="
        margin-bottom: 20px;
        overflow: hidden;
        border: 1px solid #BFDBFE;
        border-radius: 14px;
        background: #FFFFFF;
        box-shadow: 0 3px 10px rgba(15,42,85,.07);
    "
>
    {{-- NAVY TIMELINE HEADER --}}
    <div
        style="
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 17px 22px;
            background: linear-gradient(100deg, #102B55 0%, #173F7C 58%, #302F91 100%);
        "
    >
        <div
            style="
                display: flex;
                width: 42px;
                height: 42px;
                flex-shrink: 0;
                align-items: center;
                justify-content: center;
                border: 1px solid rgba(255,255,255,.25);
                border-radius: 10px;
                background: rgba(255,255,255,.12);
            "
        >
            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="23"
                height="23"
                viewBox="0 0 24 24"
                fill="none"
                stroke="#FFFFFF"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2"/>
            </svg>
        </div>

        <div style="min-width: 0;">
            <div
                style="
                    color: #FFFFFF;
                    font-size: 15px;
                    font-weight: 800;
                    letter-spacing: .3px;
                "
            >
                Document Timeline
            </div>

            <div
                style="
                    margin-top: 3px;
                    color: #DBEAFE;
                    font-size: 11px;
                    line-height: 1.5;
                "
            >
                Ringkasan alur dokumen dari MR, Approval, AMR, PO, hingga Receiving.
            </div>
        </div>
    </div>

    {{-- TIMELINE CONTENT --}}
    <div
        style="
            padding: 22px 16px 18px;
            background: linear-gradient(180deg, #EFF6FF 0%, #FFFFFF 100%);
        "
    >
        @if ($timelineEvents->isEmpty())

            <div
                style="
                    padding: 28px 16px;
                    border: 1px dashed #BFDBFE;
                    border-radius: 10px;
                    background: #FFFFFF;
                    color: #6B7280;
                    text-align: center;
                    font-size: 13px;
                "
            >
                No document milestones have been recorded.
            </div>

        @else

            <div style="overflow-x: auto; padding-bottom: 10px;">
                <div
                    style="
                        position: relative;
                        display: flex;
                        align-items: flex-start;
                        min-width: 1150px;
                    "
                >
                    @foreach ($timelineEvents as $event)

                        @php
                            $status = $event['status'] ?? 'pending';

                            $isCompleted = in_array(
                                $status,
                                ['completed', 'document'],
                                true
                            );

                            $isRejected = $status === 'rejected';

                            $nextEvent = $timelineEvents->get($loop->index + 1);

                            $nextCompleted = $nextEvent && in_array(
                                $nextEvent['status'] ?? 'pending',
                                ['completed', 'document'],
                                true
                            );

                            $connectorCompleted = $isCompleted && $nextCompleted;

                            $icon = match ($event['stage'] ?? '') {
                                'MR' => 'heroicon-o-document',
                                default => $milestoneIcons[$event['title'] ?? '']
                                    ?? 'heroicon-o-check-badge',
                            };

                            $date = $event['date'] ?? null;

                            $dateLabel = $date
                                ? \App\Support\Timezone\UserTimezone::format(
                                    $date,
                                    'd M Y H:i'
                                )
                                : 'Awaiting completion';

                            $reference = $event['reference'] ?? null;

                            $borderColor = $isCompleted
                                ? '#16A34A'
                                : ($isRejected ? '#DC2626' : '#BFDBFE');

                            $iconColor = $isCompleted
                                ? '#1D4ED8'
                                : ($isRejected ? '#DC2626' : '#9CA3AF');

                            $titleColor = $isRejected
                                ? '#DC2626'
                                : ($isCompleted ? '#173F7C' : '#9CA3AF');
                        @endphp

                        <div
                            style="
                                position: relative;
                                min-width: 230px;
                                flex: 1;
                                text-align: center;
                            "
                        >
                            @if (! $loop->last)
                                <div
                                    aria-hidden="true"
                                    style="
                                        position: absolute;
                                        z-index: 1;
                                        left: calc(50% + 105px);
                                        top: 76px;
                                        width: calc(100% - 210px);
                                        height: 6px;
                                        border-radius: 9999px;
                                        background-color: {{ $connectorCompleted ? '#2563EB' : '#D1D5DB' }};
                                    "
                                ></div>
                            @endif

                            <div
                                style="
                                    position: relative;
                                    z-index: 2;
                                    box-sizing: border-box;
                                    display: flex;
                                    width: 194px;
                                    min-height: 170px;
                                    margin: 0 auto;
                                    padding: 12px 10px;
                                    flex-direction: column;
                                    align-items: center;
                                    border: 3px solid {{ $borderColor }};
                                    border-radius: 16px;
                                    background: #FFFFFF;
                                    text-align: center;
                                    box-shadow: 0 2px 8px rgba(15,42,85,.07);
                                "
                            >
                                <div
                                    style="
                                        display: flex;
                                        width: 56px;
                                        height: 56px;
                                        flex-shrink: 0;
                                        align-items: center;
                                        justify-content: center;
                                        color: {{ $iconColor }};
                                    "
                                >
                                    <x-dynamic-component
                                        :component="$icon"
                                        class="h-8 w-8"
                                    />
                                </div>

                                <div
                                    style="
                                        margin-top: 4px;
                                        color: #1E40AF;
                                        font-size: 11px;
                                        font-weight: 700;
                                        letter-spacing: .8px;
                                        text-transform: uppercase;
                                    "
                                >
                                    {{ $event['stage'] }}
                                </div>

                                <div
                                    style="
                                        margin-top: 4px;
                                        color: {{ $titleColor }};
                                        font-size: 13px;
                                        font-weight: 700;
                                        line-height: 1.25;
                                    "
                                >
                                    {{ $event['title'] }}
                                </div>

                                @if (filled($reference))
                                    <div
                                        style="
                                            margin-top: 5px;
                                            color: #1D4ED8;
                                            font-size: 11px;
                                            font-weight: 700;
                                            overflow-wrap: anywhere;
                                        "
                                    >
                                        {!! nl2br(e($reference)) !!}
                                    </div>
                                @endif

                                <div
                                    style="
                                        margin-top: 8px;
                                        color: #6B7280;
                                        font-size: 11px;
                                        line-height: 1.4;
                                    "
                                >
                                    {{ $dateLabel }}
                                </div>
                            </div>
                        </div>

                    @endforeach
                </div>
            </div>

        @endif
    </div>
</div>