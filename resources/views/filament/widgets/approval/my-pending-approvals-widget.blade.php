<x-filament-widgets::widget>
    <div class="h-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        {{-- HEADER --}}

        <div class="flex items-center justify-between gap-4 bg-gradient-to-r from-blue-700 via-blue-600 to-sky-500 px-5 py-5 sm:px-6">

            <div class="flex min-w-0 items-center gap-3">

                <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">

                    <x-filament::icon
                        icon="heroicon-o-clipboard-document-check"
                        class="h-7 w-7 text-white"
                    />

                </div>

                <div class="min-w-0">

                    <h2 class="text-lg font-bold text-white sm:text-xl">
                        My Pending Approvals
                    </h2>

                    <p class="mt-1 text-xs text-blue-100 sm:text-sm">
                        Documents currently waiting for your approval.
                    </p>

                </div>

            </div>

            <div class="flex h-10 min-w-10 flex-shrink-0 items-center justify-center rounded-xl border border-white/30 bg-white/90 px-3 text-lg font-extrabold text-blue-700 shadow-sm">
                {{ $pendingCount }}
            </div>

        </div>


        {{-- CONTENT --}}

        <div class="p-4 sm:p-6">

            @if ($approvals->isEmpty())

                {{-- EMPTY STATE --}}

                <div class="flex min-h-[220px] flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center">

                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">

                        <x-filament::icon
                            icon="heroicon-o-check-circle"
                            class="h-8 w-8"
                        />

                    </div>

                    <h3 class="mt-4 text-sm font-bold text-gray-900">
                        No Pending Approvals
                    </h3>

                    <p class="mt-1 max-w-md text-xs text-gray-500">
                        You currently have no documents waiting for your approval.
                    </p>

                </div>

            @else

                {{-- APPROVAL LIST --}}

                <div class="overflow-hidden rounded-xl border border-gray-200">

                    <div class="divide-y divide-gray-200">

                        @foreach ($approvals as $transaction)

                            <div class="group flex flex-col gap-4 px-4 py-4 transition-colors duration-200 hover:bg-blue-50/50 sm:flex-row sm:items-center sm:justify-between sm:px-5">

                                {{-- DOCUMENT INFORMATION --}}

                                <div class="flex min-w-0 items-center gap-3">

                                    <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">

                                        <x-filament::icon
                                            icon="heroicon-o-document-text"
                                            class="h-6 w-6"
                                        />

                                    </div>

                                    <div class="min-w-0 flex-1">

                                        <div class="flex flex-wrap items-center gap-2">

                                            <span class="break-words text-sm font-extrabold text-gray-900">
                                                {{ $transaction->document_no }}
                                            </span>

                                            <x-filament::badge color="warning">
                                                {{ $this->getCurrentLevel($transaction) }}
                                            </x-filament::badge>

                                            <x-filament::badge color="gray">
                                                {{ $this->getCurrentRole($transaction) }}
                                            </x-filament::badge>

                                        </div>

                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">

                                            <span class="font-medium text-gray-600">
                                                {{ $transaction->document_type }}
                                            </span>

                                            @if ($transaction->submitted_at)

                                                <span class="hidden text-gray-300 sm:inline">•</span>

                                                <span>
                                                    Submitted
                                                    {{ \App\Support\Timezone\UserTimezone::format(
                                                        $transaction->submitted_at,
                                                        'd M Y H:i'
                                                    ) }}
                                                </span>

                                            @endif

                                        </div>

                                    </div>

                                </div>


                                {{-- ACTION --}}

                                <div class="flex flex-shrink-0 items-center sm:pl-3">

                                    <x-filament::button
                                        tag="a"
                                        size="md"
                                        color="warning"
                                        icon="heroicon-m-arrow-top-right-on-square"
                                        :href="$this->getDocumentUrl($transaction)"
                                        class="w-full sm:w-auto"
                                    >
                                        View &amp; Approve
                                    </x-filament::button>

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
                        class="rounded-lg border-gray-200 bg-white py-2 pl-3 pr-8 text-xs font-medium text-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="all">All</option>
                    </select>

                    <span>records</span>

                </div>


                @if ($approvals instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $approvals->lastPage() > 1)

                    <div class="flex items-center gap-1">

                        <button
                            type="button"
                            wire:click="$set('pendingPage', {{ max(1, $approvals->currentPage() - 1) }})"
                            @disabled($approvals->onFirstPage())
                            class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-blue-300 hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Previous
                        </button>

                        @for ($page = max(1, $approvals->currentPage() - 1); $page <= min($approvals->lastPage(), $approvals->currentPage() + 1); $page++)

                            <button
                                type="button"
                                wire:click="$set('pendingPage', {{ $page }})"
                                class="rounded-lg border px-3 py-2 text-xs font-bold transition {{ $page === $approvals->currentPage() ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50' }}"
                            >
                                {{ $page }}
                            </button>

                        @endfor

                        <button
                            type="button"
                            wire:click="$set('pendingPage', {{ min($approvals->lastPage(), $approvals->currentPage() + 1) }})"
                            @disabled($approvals->currentPage() >= $approvals->lastPage())
                            class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-blue-300 hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Next
                        </button>

                    </div>

                @endif

            </div>

        </div>

    </div>
</x-filament-widgets::widget>