<?php

namespace App\Game\Info\WhosPlaying\Controllers\Api;

use App\Flare\Pagination\Pagination;
use App\Game\Info\WhosPlaying\Requests\OnlineCharactersRequest;
use App\Game\Info\WhosPlaying\Services\OnlineCharactersService;
use App\Game\Info\WhosPlaying\Services\WhosPlayingSummaryService;
use App\Game\Info\WhosPlaying\Transformers\OnlineCharacterTransformer;
use App\Game\Info\WhosPlaying\Transformers\PlayedCharacterTransformer;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class WhosPlayingController extends Controller
{
    /**
     * @param WhosPlayingSummaryService $whosPlayingSummaryService
     * @param OnlineCharactersService $onlineCharactersService
     * @param Pagination $pagination
     * @param OnlineCharacterTransformer $onlineCharacterTransformer
     * @param PlayedCharacterTransformer $playedCharacterTransformer
     */
    public function __construct(
        private readonly WhosPlayingSummaryService $whosPlayingSummaryService,
        private readonly OnlineCharactersService $onlineCharactersService,
        private readonly Pagination $pagination,
        private readonly OnlineCharacterTransformer $onlineCharacterTransformer,
        private readonly PlayedCharacterTransformer $playedCharacterTransformer,
    ) {}

    /**
     * Return the public Who's Playing summary.
     *
     * @return JsonResponse
     */
    public function summary(): JsonResponse
    {
        return response()->json($this->whosPlayingSummaryService->summary());
    }

    /**
     * Return a page of the characters online now, or of the characters ranked by time played over the period.
     *
     * @param OnlineCharactersRequest $request
     * @return JsonResponse
     */
    public function characters(OnlineCharactersRequest $request): JsonResponse
    {
        $period = WhosPlayingPeriod::from($request->integer('period'));

        $paginator = $this->onlineCharactersService->paginate(
            $period,
            $request->integer('per_page'),
            $request->integer('page'),
        );

        $transformer = $period->isNow() ? $this->onlineCharacterTransformer : $this->playedCharacterTransformer;

        return response()->json($this->pagination->transformLengthAwarePaginator($paginator, $transformer));
    }

    /**
     * Return the number of characters online on each map.
     *
     * @return JsonResponse
     */
    public function maps(): JsonResponse
    {
        return response()->json(['counts' => $this->onlineCharactersService->countOnlineByMap()]);
    }
}
