@php
    /*
    |--------------------------------------------------------------------------
    | MR DOCUMENT TIMELINE - DISPLAY ONLY
    |--------------------------------------------------------------------------
    | Event source, order, status interpretation, dates and references are
    | preserved from DocumentTimelineService.
    */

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

<style>
    .mr-timeline-card {
        width: 100%;
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    .mr-timeline-header {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 58px;
        padding: 10px 18px;
        background: linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    .mr-timeline-header-icon {
        display: flex;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255,255,255,.24);
        border-radius: 9px;
        background: rgba(255,255,255,.10);
        color: #FFFFFF;
    }

    .mr-timeline-title {
        margin: 0;
        color: #FFFFFF;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.4;
    }

    .mr-timeline-subtitle {
        margin-top: 2px;
        color: #DBEAFE;
        font-size: 11px;
        line-height: 1.4;
    }

    .mr-timeline-body {
        padding: 20px 16px 16px;
        background: linear-gradient(180deg,#F4F8FE 0%,#FFFFFF 100%);
    }

    .mr-timeline-empty {
        padding: 30px 16px;
        border: 1px dashed #BFDBFE;
        border-radius: 9px;
        background: #FFFFFF;
        color: #6B7280;
        font-size: 12px;
        text-align: center;
    }

    .mr-timeline-scroll {
        width: 100%;
        overflow-x: auto;
        padding-bottom: 4px;
    }

    .mr-timeline-track {
        position: relative;
        display: flex;
        align-items: flex-start;
        min-width: 1150px;
        width: 100%;
    }

    .mr-timeline-step {
        position: relative;
        flex: 1 0 230px;
        min-width: 230px;
        text-align: center;
    }

    .mr-timeline-connector {
        position: absolute;
        z-index: 1;
        top: 76px;
        left: calc(50% + 105px);
        width: calc(100% - 210px);
        height: 6px;
        border-radius: 999px;
    }

    .mr-timeline-milestone {
        position: relative;
        z-index: 2;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 194px;
        min-height: 170px;
        margin: 0 auto;
        padding: 12px 10px;
        border: 3px solid #BFDBFE;
        border-radius: 16px;
        background: #FFFFFF;
        text-align: center;
        box-shadow: 0 2px 8px rgba(15,42,85,.07);
    }

    .mr-timeline-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 56px;
        height: 56px;
        flex: 0 0 56px;
    }

    .mr-timeline-stage {
        margin-top: 4px;
        color: #173F7C;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .06em;
        line-height: 1.3;
        text-transform: uppercase;
    }

    .mr-timeline-event-title {
        margin-top: 4px;
        font-size: 13px;
        font-weight: 800;
        line-height: 1.3;
    }

    .mr-timeline-reference {
        margin-top: 5px;
        color: #1D4ED8;
        font-size: 10px;
        font-weight: 800;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .mr-timeline-date {
        margin-top: 8px;
        color: #6B7280;
        font-size: 10px;
        line-height: 1.35;
    }

    @media(max-width:767px) {
        .mr-timeline-body {
            padding: 14px 10px;
        }
    }
</style>

<div class="mr-timeline-card">

    {{-- TIMELINE HEADER --}}
    <div class="mr-timeline-header">
        <div class="mr-timeline-header-icon">
            <x-heroicon-o-clock style="width:25px;height:25px;color:#FFFFFF;" />
        </div>

        <div>
            <h2 class="mr-timeline-title">Document Timeline</h2>
            <div class="mr-timeline-subtitle">
                Ringkasan alur dokumen dari MR, Approval, AMR, PO, hingga Receiving.
            </div>
        </div>
    </div>

    {{-- TIMELINE CONTENT --}}
    <div class="mr-timeline-body">

        @if ($timelineEvents->isEmpty())
            <div class="mr-timeline-empty">
                No document milestones have been recorded.
            </div>
        @else
            <div class="mr-timeline-scroll">
                <div class="mr-timeline-track">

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

                        <div class="mr-timeline-step">

                            @if (! $loop->last)
                                <div
                                    class="mr-timeline-connector"
                                    aria-hidden="true"
                                    style="background-color:{{ $connectorCompleted ? '#2563EB' : '#D1D5DB' }};"
                                ></div>
                            @endif

                            <div
                                class="mr-timeline-milestone"
                                style="border-color:{{ $borderColor }};"
                            >
                                <div class="mr-timeline-icon" style="color:{{ $iconColor }};">
                                    <x-dynamic-component
                                        :component="$icon"
                                        style="width:32px;height:32px;"
                                    />
                                </div>

                                <div class="mr-timeline-stage">
                                    {{ $event['stage'] ?? '-' }}
                                </div>

                                <div
                                    class="mr-timeline-event-title"
                                    style="color:{{ $titleColor }};"
                                >
                                    {{ $event['title'] ?? '-' }}
                                </div>

                                @if (filled($reference))
                                    <div class="mr-timeline-reference">
                                        {!! nl2br(e($reference)) !!}
                                    </div>
                                @endif

                                <div class="mr-timeline-date">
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
