<?php

namespace App\Game\Maps\Controllers\Api;

use App\Flare\Models\Character;
use App\Flare\Pagination\Pagination;
use App\Game\Info\WhosPlaying\Contracts\OnlineMapPlayersQuery;
use App\Game\Maps\Requests\MapPlayersRequest;
use App\Game\Maps\Transformers\MapPlayerTransformer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class MapPlayersController extends Controller
{
    /**
     * @param OnlineMapPlayersQuery $onlineMapPlayersQuery
     * @param Pagination $pagination
     * @param MapPlayerTransformer $mapPlayerTransformer
     */
    public function __construct(
        private readonly OnlineMapPlayersQuery $onlineMapPlayersQuery,
        private readonly Pagination $pagination,
        private readonly MapPlayerTransformer $mapPlayerTransformer,
    ) {}

    /**
     * Return a page of the other players online on the map the character is on.
     *
     * @param MapPlayersRequest $request
     * @param Character $character
     * @return JsonResponse
     */
    public function index(MapPlayersRequest $request, Character $character): JsonResponse
    {
        $page = $request->integer('page');
        $perPage = $request->integer('per_page');

        $players = $this->onlineMapPlayersQuery->players(
            $character->map->game_map_id,
            $character->id,
            $request->input('search_text'),
            $page,
            $perPage,
        );

        $paginator = new LengthAwarePaginator($players->players, $players->total, $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return response()->json($this->pagination->transformLengthAwarePaginator($paginator, $this->mapPlayerTransformer));
    }
}
