<?php

namespace App\Game\Core\Controllers\Api;

use App\Flare\Models\Character;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Battle\Services\AttackTimerService;
use App\Game\Core\Events\ShowCraftingTimeOutEvent;
use App\Game\Maps\Events\ShowTimeOutEvent;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class TimersController extends Controller
{
    /**
     * @param AttackTimerService $attackTimerService
     */
    public function __construct(private readonly AttackTimerService $attackTimerService) {}

    /**
     * Send the character's current movement, crafting and status timers.
     *
     * @param Character $character
     * @return JsonResponse
     */
    public function updateTimersForCharacter(Character $character): JsonResponse
    {
        $character = $this->attackTimerService->normalizeExpiredAttackTimer($character);

        event(new ShowTimeOutEvent($character->user, true, false, $this->remainingSeconds($character->can_move_again_at)));

        event(new ShowCraftingTimeOutEvent($character->user, $this->remainingSeconds($character->can_craft_again_at)));

        event(new UpdateCharacterStatus($character));

        return response()->json();
    }

    /**
     * Return the whole seconds left until the timestamp, or 0 when it is missing or already past.
     *
     * @param Carbon|null $timestamp
     * @return int
     */
    private function remainingSeconds(?Carbon $timestamp): int
    {
        if (is_null($timestamp) || $timestamp->isPast()) {
            return 0;
        }

        return now()->diffInSeconds($timestamp, false);
    }
}
