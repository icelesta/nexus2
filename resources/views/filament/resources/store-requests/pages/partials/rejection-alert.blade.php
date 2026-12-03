@if ($rejectionStep)
    <div class="rounded-xl border border-danger-300 bg-danger-50 p-4 dark:border-danger-800 dark:bg-danger-950">
        <div class="flex items-start gap-3">
            <div class="mt-0.5 text-danger-600 dark:text-danger-400">
                <x-heroicon-o-exclamation-triangle class="h-6 w-6" />
            </div>

            <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-danger-800 dark:text-danger-200">
                    Store Request Rejected
                </h3>

                <p class="mt-1 text-sm text-danger-700 dark:text-danger-300">
                    Rejected by:
                    <strong>{{ $rejectionStep->approver?->name ?? 'Unknown' }}</strong>
                    — Level {{ $rejectionStep->approval_level }}
                </p>

                @if ($rejectionStep->acted_at)
                    <p class="mt-1 text-xs text-danger-600 dark:text-danger-400">
                        {{ $rejectionStep->acted_at->format('d M Y H:i') }}
                    </p>
                @endif

                @if ($rejectionStep->remarks)
                    <div class="mt-3 rounded-lg bg-white/70 p-3 text-sm text-gray-800 dark:bg-gray-900/50 dark:text-gray-200">
                        <span class="font-semibold">Rejection Reason:</span>
                        <p class="mt-1 whitespace-pre-line">{{ $rejectionStep->remarks }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
