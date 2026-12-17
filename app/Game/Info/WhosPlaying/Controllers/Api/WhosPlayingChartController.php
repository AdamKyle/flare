<?php

namespace App\Game\Info\WhosPlaying\Controllers\Api;

use App\Game\Info\WhosPlaying\Requests\ChartPeriodRequest;
use App\Game\Info\WhosPlaying\Services\ActivityChartService;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class WhosPlayingChartController extends Controller
{
    /**
     * @param ActivityChartService $activityChartService
     */
    public function __construct(private readonly ActivityChartService $activityChartService) {}

    /**
     * Return the logins and sign-ups for each day of the period.
     *
     * @param ChartPeriodRequest $request
     * @return JsonResponse
     */
    public function activity(ChartPeriodRequest $request): JsonResponse
    {
        $period = WhosPlayingPeriod::from($request->integer('period'));

        return response()->json($this->activityChartService->activity($period));
    }
}
