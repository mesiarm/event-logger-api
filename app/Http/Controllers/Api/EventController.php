<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Jobs\ProcessIncomingEvent;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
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
