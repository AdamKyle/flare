<?php

namespace App\Game\Maps\Services;

use App\Flare\Models\Character;
use App\Flare\Models\Event;
use App\Flare\Models\GameMap;
use App\Flare\Models\Location;
use App\Game\Automation\Concerns\ChecksAutomationRestrictions;
use App\Game\Automation\Services\AutomationRestrictionService;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Core\Traits\CanHaveQuestItem;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Messages\Events\ServerMessageEvent as GameServerMessageEvent;
use Illuminate\Database\Eloquent\Collection;

class MovementService
{
    use CanHaveQuestItem, ChecksAutomationRestrictions, ResponseBuilder;

    /**
     * @param TraverseService $traverseService
     * @param LocationService $locationService
     */
    public function __construct(
        private readonly TraverseService $traverseService,
        private readonly LocationService $locationService,
    ) {}

    /**
     * Access the location service.
     */
    public function accessLocationService(): LocationService
    {
        return $this->locationService;
    }

    /**
     * Get traversable maps for the player.
     */
    public function getMapsToTraverse(Character $character): array
    {

        $gameMaps = GameMap::select('id', 'required_location_id', 'only_during_event_type', 'name', 'can_traverse')->get();
        $xPosition = $character->map->character_position_x;
        $yPosition = $character->map->character_position_y;
        $location = Location::where('game_map_id', $character->map->game_map_id)
            ->where('x', $xPosition)
            ->where('y', $yPosition)
            ->first();

        return $this->filterTraversableMaps($character, $gameMaps, $location);
    }

    /**
     * Lets the players traverse from one plane to another.
     */
    public function updateCharacterPlane(int $mapId, Character $character): array
    {
        $restriction = $this->automationRestrictionErrorResult($character, AutomationRestrictionService::TRAVERSE);

        if (! is_null($restriction)) {
            return $restriction;
        }

        if (! $this->traverseService->canTravel($mapId, $character)) {
            return $this->errorResult('You are missing a required item to travel to that plane.');
        }

        $this->traverseService->travel($mapId, $character);

        $character = $character->refresh();

        $location = Location::where('game_map_id', $character->map->game_map_id)
            ->where('x', $character->map->character_position_x)
            ->where('y', $character->map->character_position_y)
            ->whereNotNull('quest_reward_item_id')
            ->first();

        if (! is_null($location)) {
            $this->giveLocationReward($character, $location);
        }

        $mapType = $character->map->gameMap->mapType();

        return $this->successResult([
            'can_access_hell_forged_shop' => $mapType->isHell(),
            'can_access_purgatory_chains_shop' => $mapType->isPurgatory(),
            'can_access_twisted_earth_shop' => $mapType->isTwistedMemories(),
            'can_access_hell_forged' => $mapType->isHell(),
            'can_access_purgatory_chains' => $mapType->isPurgatory(),
            'can_access_twisted_earth' => $mapType->isTwistedMemories(),
        ]);
    }

    /**
     * Give the player the location's quest reward item when they can still receive it.
     *
     * @param Character $character
     * @param Location $location
     * @return void
     */
    public function giveLocationReward(Character $character, Location $location): void
    {
        if (! is_null($location->questRewardItem)) {
            $item = $location->questRewardItem;

            if (! $this->canHaveItem($character, $item)) {
                return;
            }

            $slot = $character->inventory->slots()->create([
                'inventory_id' => $character->inventory->id,
                'item_id' => $location->questRewardItem->id,
            ]);

            $questItem = $location->questRewardItem;

            if (! is_null($questItem->effect)) {
                $message = $character->name.' has found: '.$questItem->affix_name;

                broadcast(new GlobalMessageEvent($message));
            }

            event(new GameServerMessageEvent($character->user, 'You found: '.$questItem->affix_name, $slot->id));

            event(new UpdateCharacterStatus($character));
        }
    }

    /**
     * Filter out the game maps the player cannot traverse to and describe the rest with the item they need.
     *
     * @param Character $character
     * @param Collection $gameMaps
     * @param Location|null $location
     * @return array
     */
    protected function filterTraversableMaps(Character $character, Collection $gameMaps, ?Location $location = null): array
    {
        return $gameMaps->reject(function (GameMap $gameMap) use ($character, $location) {
            return $this->requiresUnvisitedLocation($character, $gameMap, $location) || $this->isOutsideItsEvent($gameMap) || ! $gameMap->can_traverse;
        })->map(function (GameMap $gameMap) {
            return array_merge($gameMap->toArray(), [
                'map_required_item' => $this->locationService->getMapRequiredItem($gameMap),
            ]);
        })->values()->toArray();
    }

    /**
     * Determine whether the game map is hidden because the player is outside Purgatory and not standing at its required location.
     *
     * @param Character $character
     * @param GameMap $gameMap
     * @param Location|null $location
     * @return bool
     */
    private function requiresUnvisitedLocation(Character $character, GameMap $gameMap, ?Location $location): bool
    {
        return ! is_null($gameMap->required_location_id) &&
            ! $character->map->gameMap->mapType()->isPurgatory() &&
            (is_null($location) || $location->id !== $gameMap->required_location_id);
    }

    /**
     * Determine whether the game map is only open during an event that is not running.
     *
     * @param GameMap $gameMap
     * @return bool
     */
    private function isOutsideItsEvent(GameMap $gameMap): bool
    {
        return ! is_null($gameMap->only_during_event_type) &&
            is_null(Event::where('type', $gameMap->only_during_event_type)->first());
    }
}
