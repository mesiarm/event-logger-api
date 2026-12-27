<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EventStatsService;
use Illuminate\Http\JsonResponse;

class AdminStatsController extends Controller
{
    public function __construct(private readonly EventStatsService $stats) {}

    /**
     * Get global event statistics
     *
     * Returns aggregate statistics across every client. Requires the
     * `stats:admin` token ability, which is only granted to clients created
     * with `client:create --admin`.
     */
    public function show(): JsonResponse
    {
        return response()->json($this->stats->global());
    }
}
