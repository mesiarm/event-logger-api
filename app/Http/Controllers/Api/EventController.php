<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Jobs\ProcessIncomingEvent;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    /**
     * Submit an event
     *
     * Validates the event and queues it for asynchronous processing. The
     * event is not persisted synchronously — a `202` only confirms it was
     * accepted onto the queue, not that the row exists yet. Requires the
     * `events:write` token ability.
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        ProcessIncomingEvent::dispatch(
            clientId: $request->user()->id,
            eventType: $request->validated('event_type'),
            payload: $request->validated('payload'),
            ipAddress: $request->ip(),
        );

        return response()->json([
            'message' => 'Event accepted for processing.',
        ], 202);
    }
}
