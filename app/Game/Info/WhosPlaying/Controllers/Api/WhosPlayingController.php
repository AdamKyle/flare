<?php

namespace App\Game\Info\WhosPlaying\Controllers\Api;

use App\Game\Info\WhosPlaying\Services\WhosPlayingSummaryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class WhosPlayingController extends Controller
{
    /**
     * @param WhosPlayingSummaryService $whosPlayingSummaryService
     */
    public function __construct(private readonly WhosPlayingSummaryService $whosPlayingSummaryService) {}

    /**
     * Return the public Who's Playing summary.
     *
     * @return JsonResponse
     */
    public function summary(): JsonResponse
    {
        return response()->json($this->whosPlayingSummaryService->summary());
    }
}
