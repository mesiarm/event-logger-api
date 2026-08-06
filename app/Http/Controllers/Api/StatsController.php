<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EventStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function __construct(private readonly EventStatsService $stats) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(
            $this->stats->forClient($request->user())
        );
    }
}
