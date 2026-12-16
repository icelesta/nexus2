<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\CalendarEvent;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UpcomingEventsMeetingsWidget extends Widget
{
    protected string $view =
        'filament.widgets.upcoming-events-meetings-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 20;

    public string $activeTab = 'all';

    public string $search = '';

    protected function getBaseQuery(): Builder
    {
        $userId = auth()->id();
        $now = now();

        return CalendarEvent::query()
            ->where('status', 'SCHEDULED')
            ->where(function (Builder $query) use ($now): void {
                $query
                    ->where('start_at', '>=', $now)
                    ->orWhere(function (Builder $query) use ($now): void {
                        $query
                            ->whereNotNull('end_at')
                            ->where('end_at', '>=', $now);
                    });
            })
            ->where(function (Builder $query) use ($userId): void {
                $query
                    ->where(function (Builder $query) use ($userId): void {
                        $query
                            ->where('visibility', 'PERSONAL')
                            ->where('created_by', $userId);
                    })
                    ->orWhere(function (Builder $query) use ($userId): void {
                        $query
                            ->where('visibility', 'USERS')
                            ->where(function (Builder $query) use ($userId): void {
                                $query
                                    ->where('created_by', $userId)
                                    ->orWhereHas(
                                        'participants',
                                        fn ($participantQuery) =>
                                            $participantQuery->where('user_id', $userId)
                                    );
                            });
                    })
                    ->orWhere('visibility', 'COMPANY');
            });
    }

    public function getEvents(): Collection
    {
        $userId = auth()->id();

        $query = $this->getBaseQuery()
            ->with([
                'creator',
                'participants' => fn ($query) =>
                    $query->where('user_id', $userId),
            ]);

        if ($this->activeTab === 'events') {
            $query->where('event_type', 'EVENT');
        }

        if ($this->activeTab === 'meetings') {
            $query->where('event_type', 'MEETING');
        }

        if ($this->activeTab === 'invitations') {
            $query
                ->where('visibility', 'USERS')
                ->where('created_by', '!=', $userId)
                ->whereHas(
                    'participants',
                    fn ($participantQuery) =>
                        $participantQuery->where('user_id', $userId)
                );
        }

        if (filled($this->search)) {
            $query->where(
                'title',
                'like',
                '%' . trim($this->search) . '%'
            );
        }

        return $query
            ->orderBy('start_at')
            ->limit(5)
            ->get();
    }

    public function getTabCounts(): array
    {
        $events = $this->getBaseQuery();
        $userId = auth()->id();

        return [
            'all' => (clone $events)->count(),

            'events' => (clone $events)
                ->where('event_type', 'EVENT')
                ->count(),

            'meetings' => (clone $events)
                ->where('event_type', 'MEETING')
                ->count(),

            'invitations' => (clone $events)
                ->where('visibility', 'USERS')
                ->where('created_by', '!=', $userId)
                ->whereHas(
                    'participants',
                    fn ($query) => $query->where('user_id', $userId)
                )
                ->count(),
        ];
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, [
            'all',
            'events',
            'meetings',
            'invitations',
        ], true)) {
            return;
        }

        $this->activeTab = $tab;
    }
}