<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Support\Facades\DB;

class EventStatsService
{
    /**
     * @return array<string, mixed>
     */
    public function forClient(Client $client): array
    {
        return [
            'total_events' => $client->events()->count(),
            'events_by_type' => $client->events()
                ->select('event_type', DB::raw('count(*) as count'))
                ->groupBy('event_type')
                ->orderByDesc('count')
                ->pluck('count', 'event_type'),
            'events_last_24h' => $client->events()
                ->where('created_at', '>=', now()->subDay())
                ->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function global(): array
    {
        return [
            'total_events' => Event::count(),
            'total_clients' => [
                'active' => Client::where('is_active', true)->count(),
                'total' => Client::count(),
            ],
            'events_by_type' => Event::select('event_type', DB::raw('count(*) as count'))
                ->groupBy('event_type')
                ->orderByDesc('count')
                ->pluck('count', 'event_type'),
            'events_last_24h' => Event::where('created_at', '>=', now()->subDay())->count(),
            'events_by_client' => Event::query()
                ->selectRaw('client_id, count(*) as count')
                ->groupBy('client_id')
                ->orderByDesc('count')
                ->with('client:id,name')
                ->limit(10)
                ->get()
                ->map(fn (Event $event) => [
                    'client_id' => $event->client_id,
                    'client_name' => $event->client?->name,
                    'count' => (int) $event->count,
                ]),
        ];
    }
}
