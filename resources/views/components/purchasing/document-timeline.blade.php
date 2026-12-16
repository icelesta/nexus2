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

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

    {{-- Timeline Header --}}
    <div
        class="flex items-center gap-3 border-b border-blue-950 px-6 py-4"
        style="background: linear-gradient(110deg, #102B55 0%, #173F7C 58%, #302F91 100%);"
    >
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-white/25 bg-white/10">
            <x-heroicon-o-clock class="h-6 w-6 text-white" />
        </div>

        <div class="min-w-0">
            <h2 class="text-base font-bold text-white">
                Document Timeline
            </h2>

            <p class="mt-0.5 text-xs text-blue-100">
                Ringkasan alur dokumen dari MR, Approval, AMR, PO, hingga Receiving.
            </p>
        </div>
    </div>

    {{-- Timeline Content --}}
    <div class="bg-white px-4 py-5 sm:px-6">

        @if ($timelineEvents->isEmpty())

            <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                <x-heroicon-o-clock class="mx-auto h-9 w-9 text-slate-400" />

                <p class="mt-3 text-sm font-semibold text-slate-600">
                    No document milestones have been recorded.
                </p>
            </div>

        @else

            <div class="overflow-x-auto pb-3">
                <div class="relative flex min-w-[1150px] items-start">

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
                                : ($isRejected ? '#DC2626' : '#CBD5E1');

                            $iconColor = $isCompleted
                                ? '#16A34A'
                                : ($isRejected ? '#DC2626' : '#94A3B8');

                            $titleColor = $isRejected
                                ? '#DC2626'
                                : ($isCompleted ? '#173F7C' : '#64748B');

                            $connectorColor = $connectorCompleted
                                ? '#2563EB'
                                : '#CBD5E1';
                        @endphp

                        <div class="relative min-w-[230px] flex-1 text-center">

                            {{-- Milestone Connector --}}
                            @if (! $loop->last)
                                <div
                                    aria-hidden="true"
                                    style="
                                        position:absolute;
                                        z-index:1;
                                        left:calc(50% + 105px);
                                        top:76px;
                                        width:calc(100% - 210px);
                                        height:5px;
                                        border-radius:9999px;
                                        background-color:{{ $connectorColor }};
                                    "
                                ></div>
                            @endif

                            {{-- Milestone Card --}}
                            <div
                                style="
                                    position:relative;
                                    z-index:2;
                                    box-sizing:border-box;
                                    width:194px;
                                    min-height:170px;
                                    margin-left:auto;
                                    margin-right:auto;
                                    padding:12px 10px;
                                    border:2px solid {{ $borderColor }};
                                    border-radius:14px;
                                    background-color:#FFFFFF;
                                    display:flex;
                                    flex-direction:column;
                                    align-items:center;
                                    text-align:center;
                                    box-shadow:0 2px 6px rgba(15,42,85,.06);
                                "
                            >

                                {{-- Milestone Icon --}}
                                <div
                                    style="
                                        width:56px;
                                        height:56px;
                                        display:flex;
                                        align-items:center;
                                        justify-content:center;
                                        color:{{ $iconColor }};
                                        flex-shrink:0;
                                    "
                                >
                                    <x-dynamic-component
                                        :component="$icon"
                                        class="h-8 w-8"
                                    />
                                </div>

                                {{-- Stage --}}
                                <div class="mt-1 text-[11px] font-bold uppercase tracking-wider text-blue-800">
                                    {{ $event['stage'] ?? '-' }}
                                </div>

                                {{-- Event Title --}}
                                <div
                                    style="
                                        margin-top:4px;
                                        font-size:13px;
                                        font-weight:700;
                                        line-height:1.3;
                                        color:{{ $titleColor }};
                                    "
                                >
                                    {{ $event['title'] ?? '-' }}
                                </div>

                                {{-- Document Reference --}}
                                @if (filled($reference))
                                    <div class="mt-1 break-words text-[11px] font-bold text-blue-700">
                                        {!! nl2br(e($reference)) !!}
                                    </div>
                                @endif

                                {{-- Event Date --}}
                                <div class="mt-2 text-[11px] leading-snug text-slate-500">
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