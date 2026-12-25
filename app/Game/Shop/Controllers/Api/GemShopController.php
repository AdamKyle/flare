<?php

namespace App\Game\Shop\Controllers\Api;

use App\Flare\Models\Character;
use App\Flare\Models\GemBagSlot;
use App\Game\Shop\Services\GemShopService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class GemShopController extends Controller
{
    /**
     * @param GemShopService $gemShopService
     */
    public function __construct(private readonly GemShopService $gemShopService) {}

    /**
     * Sell one gem stack from the character's Gem Bag.
     *
     * @param Character $character
     * @param GemBagSlot $gemBagSlot
     * @return JsonResponse
     */
    public function sellSingleGem(Character $character, GemBagSlot $gemBagSlot): JsonResponse
    {
        $result = $this->gemShopService->sellGem($character, $gemBagSlot->id);

        $status = $result['status'];
        unset($result['status']);

        return response()->json($result, $status);
    }

    /**
     * Sell every gem stack in the character's Gem Bag.
     *
     * @param Character $character
     * @return JsonResponse
     */
    public function sellAllGems(Character $character): JsonResponse
    {
        $result = $this->gemShopService->sellAllGems($character);

        $status = $result['status'];
        unset($result['status']);

        return response()->json($result, $status);
    }
}
