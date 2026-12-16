<div class="w-full space-y-4">

    @php
        $events = $this->getEvents();
        $counts = $this->getTabCounts();

        $tabs = [
            'all' => 'All',
            'events' => 'Events',
            'meetings' => 'Meetings',
            'invitations' => 'My Invitations',
        ];
    @endphp

    {{-- HEADER BANNER --}}
    <div
        class="relative isolate overflow-hidden rounded-2xl border border-slate-700/40 shadow-lg"
        style="background-image: linear-gradient(90deg, rgba(8, 20, 43, .96) 0%, rgba(8, 20, 43, .82) 48%, rgba(8, 20, 43, .30) 100%), url('{{ asset('images/calendar/calendar-header.png') }}'); background-size: cover; background-position: center;"
    >
        <div class="relative z-10 flex min-h-[170px] flex-col justify-between gap-6 p-6 sm:flex-row sm:items-center sm:px-9 sm:py-7">

            <div>
                <div class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[0.25em] text-amber-300">
                    <x-heroicon-o-calendar-days class="h-4 w-4" />
                    Nexus 2.0
                </div>

                <h2 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    Upcoming Events &amp; Meetings
                </h2>

                <p class="mt-2 max-w-xl text-sm text-slate-200">
                    Stay informed about your upcoming events, meetings and invitations.
                </p>

                <div class="mt-5 h-1 w-20 rounded-full bg-amber-400"></div>
            </div>

            <a
                href="{{ \App\Filament\Pages\Calendar::getUrl() }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-amber-300/60 bg-amber-400 px-5 py-3 text-sm font-bold text-slate-950 shadow-lg transition hover:bg-amber-300"
            >
                <x-heroicon-o-calendar class="h-4 w-4" />
                View Calendar
                <x-heroicon-o-arrow-up-right class="h-4 w-4" />
            </a>

        </div>
    </div>

    {{-- CONTENT CARD --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">

        {{-- TABS AND SEARCH --}}
        <div class="flex flex-col gap-4 border-b border-gray-200 p-4 dark:border-gray-700 lg:flex-row lg:items-center lg:justify-between">

            <div class="flex flex-wrap items-center gap-2">

                @foreach ($tabs as $key => $label)

                    <button
                        type="button"
                        wire:click="setTab('{{ $key }}')"
                        class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-semibold transition
                            {{ $activeTab === $key
                                ? 'bg-slate-900 text-white shadow-sm dark:bg-amber-400 dark:text-slate-950'
                                : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'
                            }}"
                    >
                        {{ $label }}

                        <span
                            class="rounded-md px-1.5 py-0.5 text-[10px] font-bold
                                {{ $activeTab === $key
                                    ? 'bg-white/15 text-white dark:bg-slate-900/10 dark:text-slate-950'
                                    : 'bg-white text-gray-500 dark:bg-gray-700 dark:text-gray-300'
                                }}"
                        >
                            {{ $counts[$key] ?? 0 }}
                        </span>
                    </button>

                @endforeach

            </div>

            <div class="relative w-full lg:max-w-xs">
                <x-heroicon-o-magnifying-glass
                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                />

                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search agenda..."
                    class="w-full rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-700 outline-none transition placeholder:text-gray-400 focus:border-amber-400 focus:ring-2 focus:ring-amber-400/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                />
            </div>

        </div>

        {{-- EVENTS TABLE --}}
        <div class="overflow-x-auto">

            @if ($events->isNotEmpty())

                <table class="w-full min-w-[950px] divide-y divide-gray-200 dark:divide-gray-700">

                    <thead class="bg-gray-50 dark:bg-gray-800/70">
                        <tr>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Date &amp; Time
                            </th>

                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Agenda / Title
                            </th>

                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Type
                            </th>

                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Location / Meeting
                            </th>

                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Organizer
                            </th>

                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                RSVP
                            </th>

                            <th class="px-5 py-3 text-right text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">

                        @foreach ($events as $event)

                            @php
                                $participant = $event->participants->first();

                                $response = $participant?->response_status;

                                $typeStyles = [
                                    'MEETING' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',
                                    'EVENT' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                                    'REMINDER' => 'bg-purple-50 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400',
                                    'DEADLINE' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
                                ];

                                $rsvpStyles = [
                                    'ACCEPTED' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                                    'DECLINED' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
                                    'TENTATIVE' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                                    'PENDING' => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
                                ];
                            @endphp

                            <tr class="transition hover:bg-gray-50/80 dark:hover:bg-gray-800/40">

                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                        {{ \App\Support\Timezone\UserTimezone::format($event->start_at, 'd M Y') }}
                                    </div>

                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        {{ \App\Support\Timezone\UserTimezone::format($event->start_at, 'H:i') }}

                                        @if ($event->end_at)
                                            – {{ \App\Support\Timezone\UserTimezone::format($event->end_at, 'H:i') }}
                                        @endif
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="max-w-xs truncate text-sm font-semibold text-gray-800 dark:text-gray-100">
                                        {{ $event->title }}
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-md px-2.5 py-1 text-[10px] font-bold {{ $typeStyles[$event->event_type] ?? 'bg-gray-100 text-gray-600' }}">
                                        {{ $event->event_type }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    @if ($event->location)
                                        <div class="flex max-w-[180px] items-center gap-1.5 truncate text-xs text-gray-600 dark:text-gray-300">
                                            <x-heroicon-o-map-pin class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                                            {{ $event->location }}
                                        </div>
                                    @elseif ($event->meeting_url)
                                        <a href="{{ $event->meeting_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400">
                                            Join Meeting
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-xs text-gray-600 dark:text-gray-300">
                                    {{ $event->creator?->name ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($participant)
                                        <span class="inline-flex rounded-md px-2.5 py-1 text-[10px] font-bold {{ $rsvpStyles[$response] ?? 'bg-gray-100 text-gray-600' }}">
                                            {{ $response ?? 'PENDING' }}
                                        </span>
                                    @elseif ($event->visibility === 'COMPANY')
                                        <span class="text-xs text-gray-400">Company event</span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    @if ($event->visibility === 'USERS' && $event->created_by !== auth()->id() && $response === 'PENDING')
                                        <a
                                            href="{{ \App\Filament\Pages\Notifications::getUrl() }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-400 px-3 py-2 text-xs font-bold text-slate-950 transition hover:bg-amber-300"
                                        >
                                            Respond
                                            <x-heroicon-o-arrow-right class="h-3.5 w-3.5" />
                                        </a>
                                    @elseif ($event->meeting_url)
                                        <a
                                            href="{{ $event->meeting_url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-xs font-semibold text-blue-600 hover:underline dark:text-blue-400"
                                        >
                                            Join
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">View</span>
                                    @endif
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            @else

                {{-- EMPTY STATE --}}
                <div class="flex min-h-[230px] flex-col items-center justify-center px-6 py-10 text-center">

                    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-500 dark:bg-amber-500/10">
                        <x-heroicon-o-calendar-days class="h-7 w-7" />
                    </div>

                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-100">
                        No Upcoming Events
                    </h3>

                    <p class="mt-1 max-w-md text-sm text-gray-500 dark:text-gray-400">
                        There are no upcoming events or meetings matching your selection.
                    </p>

                    <a
                        href="{{ \App\Filament\Pages\Calendar::getUrl() }}"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-amber-600 hover:text-amber-700 dark:text-amber-400"
                    >
                        Open Calendar
                        <x-heroicon-o-arrow-right class="h-4 w-4" />
                    </a>

                </div>

            @endif

        </div>

        {{-- FOOTER --}}
        @if ($events->isNotEmpty())
            <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/70 px-5 py-3 dark:border-gray-700 dark:bg-gray-800/50">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Showing {{ $events->count() }} upcoming agenda
                    {{ $events->count() === 1 ? 'item' : 'items' }}
                </p>

                <a
                    href="{{ \App\Filament\Pages\Calendar::getUrl() }}"
                    class="text-xs font-semibold text-amber-600 transition hover:text-amber-700 dark:text-amber-400"
                >
                    View all
                </a>
            </div>
        @endif

    </div>

</div>