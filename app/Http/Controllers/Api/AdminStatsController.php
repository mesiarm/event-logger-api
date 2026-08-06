<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EventStatsService;
use Illuminate\Http\JsonResponse;

class AdminStatsController extends Controller
{
    public function __construct(private readonly EventStatsService $stats) {}

    public function show(): JsonResponse
    {
        return response()->json($this->stats->global());
    }
}
