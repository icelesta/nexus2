<x-filament-widgets::widget>
    <div class="h-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        {{-- HEADER --}}

        <div class="flex items-center justify-between gap-4 bg-gradient-to-r from-violet-700 via-purple-600 to-fuchsia-600 px-5 py-5 sm:px-6">

            <div class="flex min-w-0 items-center gap-3">

                <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">

                    <x-filament::icon
                        icon="heroicon-o-squares-2x2"
                        class="h-7 w-7 text-white"
                    />

                </div>

                <div class="min-w-0">

                    <h2 class="text-lg font-bold text-white sm:text-xl">
                        Recent Approval Activity
                    </h2>

                    <p class="mt-1 text-xs text-purple-100 sm:text-sm">
                        Latest approval workflow activity.
                    </p>

                </div>

            </div>


            {{-- TOTAL ACTIVITY --}}

            <div class="flex h-10 min-w-10 flex-shrink-0 items-center justify-center rounded-xl border border-white/30 bg-white/90 px-3 text-lg font-extrabold text-purple-700 shadow-sm">

                {{ $activities instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
                    ? $activities->total()
                    : $activities->count()
                }}

            </div>

        </div>


        {{-- CONTENT --}}

        <div class="p-4 sm:p-6">

            @if ($activities->isEmpty())

                {{-- EMPTY STATE --}}

                <div class="flex min-h-[220px] flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center">

                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-purple-50 text-purple-600">

                        <x-filament::icon
                            icon="heroicon-o-clock"
                            class="h-8 w-8"
                        />

                    </div>

                    <h3 class="mt-4 text-sm font-bold text-gray-900">
                        No Recent Approval Activity
                    </h3>

                    <p class="mt-1 max-w-md text-xs text-gray-500">
                        Approval activity will appear here when documents move through the approval workflow.
                    </p>

                </div>

            @else

                {{-- ACTIVITY LIST --}}

                <div class="overflow-hidden rounded-xl border border-gray-200">

                    <div class="divide-y divide-gray-200">

                        @foreach ($activities as $activity)

                            @php

                                $status = $activity->status;

                                $statusLabel = $this->getStatusLabel($status);

                                $statusColor = $this->getStatusColor($status);

                                $documentUrl = $this->getDocumentUrl(
                                    $activity->document_type,
                                    (int) $activity->document_id
                                );

                                $statusIcon = $this->getStatusIcon($status);

                                $statusIconClasses = match ($status) {
                                    'APPROVED' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                                    'REJECTED' => 'bg-rose-50 text-rose-600 ring-rose-100',
                                    'PENDING' => 'bg-amber-50 text-amber-600 ring-amber-100',
                                    'CANCELLED' => 'bg-gray-100 text-gray-500 ring-gray-200',
                                    default => 'bg-purple-50 text-purple-600 ring-purple-100',
                                };

                            @endphp


                            <div class="group flex flex-col gap-3 px-4 py-3.5 transition-colors duration-200 hover:bg-purple-50/40 sm:flex-row sm:items-center sm:justify-between sm:px-5">

                                {{-- STATUS ICON + DOCUMENT INFORMATION --}}

                                <div class="flex min-w-0 items-center gap-3">

                                    <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full ring-1 {{ $statusIconClasses }}">

                                        <x-filament::icon
                                            :icon="$statusIcon"
                                            class="h-5 w-5"
                                        />

                                    </div>


                                    <div class="min-w-0 flex-1">

                                        {{-- DOCUMENT NUMBER + STATUS --}}

                                        <div class="flex flex-wrap items-center gap-2">

                                            @if ($documentUrl)

                                                <a
                                                    href="{{ $documentUrl }}"
                                                    class="break-words text-sm font-extrabold text-gray-900 transition hover:text-purple-700"
                                                >
                                                    {{ $activity->document_no }}
                                                </a>

                                            @else

                                                <span class="break-words text-sm font-extrabold text-gray-900">
                                                    {{ $activity->document_no }}
                                                </span>

                                            @endif


                                            <x-filament::badge :color="$statusColor">
                                                {{ $statusLabel }}
                                            </x-filament::badge>

                                        </div>


                                        {{-- DOCUMENT TYPE + COMPLETION DATE --}}

                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">

                                            <span class="font-medium text-gray-600">
                                                {{ $activity->document_type }}
                                            </span>

                                            @if ($activity->completed_at)

                                                <span class="hidden text-gray-300 sm:inline">•</span>

                                                <span>
                                                    Completed
                                                    {{ \App\Support\Timezone\UserTimezone::format(
                                                        $activity->completed_at,
                                                        'd M Y H:i'
                                                    ) }}
                                                </span>

                                            @endif

                                        </div>

                                    </div>

                                </div>


                                {{-- VIEW ACTION --}}

                                <div class="flex flex-shrink-0 items-center sm:pl-3">

                                    @if ($documentUrl)

                                        <x-filament::button
                                            tag="a"
                                            size="sm"
                                            color="gray"
                                            icon="heroicon-m-arrow-top-right-on-square"
                                            :href="$documentUrl"
                                            class="w-full sm:w-auto"
                                        >
                                            View
                                        </x-filament::button>

                                    @endif

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>

            @endif


            {{-- PAGINATION --}}

            <div class="mt-5 flex flex-col gap-3 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex items-center gap-2 text-xs text-gray-500">

                    <span>Show</span>

                    <select
                        wire:model.live="perPage"
                        class="rounded-lg border-gray-200 bg-white py-2 pl-3 pr-8 text-xs font-medium text-gray-700 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                    >
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="all">All</option>
                    </select>

                    <span>records</span>

                </div>


                @if ($activities instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $activities->lastPage() > 1)

                    <div class="flex items-center gap-1">

                        <button
                            type="button"
                            wire:click="$set('activityPage', {{ max(1, $activities->currentPage() - 1) }})"
                            @disabled($activities->onFirstPage())
                            class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-purple-300 hover:bg-purple-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Previous
                        </button>

                        @for ($page = max(1, $activities->currentPage() - 1); $page <= min($activities->lastPage(), $activities->currentPage() + 1); $page++)

                            <button
                                type="button"
                                wire:click="$set('activityPage', {{ $page }})"
                                class="rounded-lg border px-3 py-2 text-xs font-bold transition {{ $page === $activities->currentPage() ? 'border-purple-500 bg-purple-50 text-purple-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50' }}"
                            >
                                {{ $page }}
                            </button>

                        @endfor

                        <button
                            type="button"
                            wire:click="$set('activityPage', {{ min($activities->lastPage(), $activities->currentPage() + 1) }})"
                            @disabled($activities->currentPage() >= $activities->lastPage())
                            class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-purple-300 hover:bg-purple-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Next
                        </button>

                    </div>

                @endif

            </div>

        </div>

    </div>
</x-filament-widgets::widget>