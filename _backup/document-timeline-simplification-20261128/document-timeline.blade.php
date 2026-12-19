@php
    $timelineEvents = collect($timeline['events'] ?? []);

    $statusStyles = [
        'completed' => [
            'icon' => 'heroicon-o-check-circle',
            'color' => 'text-success-600',
            'background' => 'bg-success-50',
            'border' => 'border-success-300',
        ],
        'rejected' => [
            'icon' => 'heroicon-o-x-circle',
            'color' => 'text-danger-600',
            'background' => 'bg-danger-50',
            'border' => 'border-danger-300',
        ],
        'pending' => [
            'icon' => 'heroicon-o-clock',
            'color' => 'text-warning-600',
            'background' => 'bg-warning-50',
            'border' => 'border-warning-300',
        ],
        'document' => [
            'icon' => 'heroicon-o-document-text',
            'color' => 'text-primary-600',
            'background' => 'bg-primary-50',
            'border' => 'border-primary-300',
        ],
    ];
@endphp

<x-filament::section>
    <x-slot name="heading">
        Document Timeline
    </x-slot>

    <x-slot name="description">
        Document journey and recorded activities for this Purchase Order.
    </x-slot>

    @if ($timelineEvents->isEmpty())
        <div class="py-5 text-center text-sm text-gray-500">
            No document timeline activities have been recorded.
        </div>
    @else
        <div class="overflow-x-auto pb-3">
            <div class="flex min-w-max items-start gap-0">
                @foreach ($timelineEvents as $index => $event)
                    @php
                        $style = $statusStyles[$event['status']]
                            ?? $statusStyles['pending'];

                        $date = $event['date'] ?? null;

                        $dateLabel = $date
                            ? \App\Support\Timezone\UserTimezone::format(
                                $date,
                                'd M Y H:i'
                            )
                            : 'Date not recorded';
                    @endphp

                    <div class="w-64 shrink-0">
                        <div class="flex items-center">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border {{ $style['border'] }} {{ $style['background'] }} {{ $style['color'] }}">
                                <x-dynamic-component
                                    :component="$style['icon']"
                                    class="h-5 w-5"
                                />
                            </div>

                            @if (! $loop->last)
                                <div class="h-0.5 flex-1 bg-gray-200 dark:bg-gray-700"></div>
                            @endif
                        </div>

                        <div class="mt-3 pr-5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                {{ $event['stage'] }}
                            </div>

                            <div class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ $event['title'] }}
                            </div>

                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ $dateLabel }}
                            </div>

                            @if (filled($event['description'] ?? null))
                                <div class="mt-2 text-xs text-gray-600 dark:text-gray-300">
                                    {{ $event['description'] }}
                                </div>
                            @endif

                            @if (filled($event['reference'] ?? null))
                                <div class="mt-1 text-[11px] font-medium text-gray-500">
                                    {{ $event['reference'] }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-filament::section>
