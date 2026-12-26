<?php

namespace App\Game\Maps\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GameMap;
use App\Flare\Models\Item;
use App\Flare\Models\Kingdom;
use App\Flare\Models\Location;
use App\Flare\Models\User;
use App\Game\Automation\Concerns\ChecksAutomationRestrictions;
use App\Game\Automation\Services\AutomationRestrictionService;
use App\Game\Battle\Services\ConjureService;
use App\Game\Core\Chance\ChanceCalculator;
use App\Game\Maps\Cache\CoordinatesCache;
use App\Game\Maps\Services\Common\UpdateRaidMonstersForLocation;
use App\Game\Maps\Values\LocationType;
use App\Game\Maps\Values\MapName;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Events\ServerMessageEvent;
use App\Game\Monsters\Services\MonsterListService;
use Exception;
use Illuminate\Support\Facades\Cache;

class BaseMovementService
{
    use ChecksAutomationRestrictions, UpdateRaidMonstersForLocation;

    /**
     * @param MapTileValue $mapTileValue
     * @param CoordinatesCache $coordinatesCache
     * @param ConjureService $conjureService
     * @param MovementService $movementService
     * @param TraverseService $traverseService
     * @param MonsterListService $monsterListService
     * @param ChanceCalculator $chanceCalculator
     */
    public function __construct(
        protected MapTileValue $mapTileValue,
        protected readonly CoordinatesCache $coordinatesCache,
        protected readonly ConjureService $conjureService,
        protected readonly MovementService $movementService,
        protected readonly TraverseService $traverseService,
        protected readonly MonsterListService $monsterListService,
        protected readonly ChanceCalculator $chanceCalculator,
    ) {}

    protected int $x;

    protected int $y;

    protected int $cost;

    protected int $timeout;

    /**
     * Set the coordinates to travel to.
     *
     * @param int $x
     * @param int $y
     * @return BaseMovementService
     */
    public function setCoordinatesToTravelTo(int $x, int $y): BaseMovementService
    {
        $this->x = $x;
        $this->y = $y;

        return $this;
    }

    /**
     * Set the cost of the teleport.
     *
     * @param int $cost
     * @return BaseMovementService
     */
    public function setCost(int $cost): BaseMovementService
    {
        $this->cost = $cost;

        return $this;
    }

    /**
     * Set the timeout value.
     *
     * @param int $timeout
     * @return BaseMovementService
     */
    public function setTimeOutValue(int $timeout): BaseMovementService
    {
        $this->timeout = $timeout;

        return $this;
    }

    /**
     * Traverse the Character to Twisted Memories when the location is a Twisted Gate.
     *
     * @param Location $location
     * @param Character $character
     * @return bool
     */
    protected function traversePlayer(Location $location, Character $character): bool
    {
        if ($location->type === LocationType::TWISTED_GATE->value) {
            $gameMap = GameMap::where('name', MapName::TWISTED_MEMORIES->value)->first();

            if (is_null($gameMap)) {
                throw new Exception('Could not traverse to Twisted Gate.');
            }

            $this->traverseService->travel($gameMap->id, $character);

            return true;
        }

        return false;
    }

    /**
     * Move the character to the coordinates being travelled to, for the movement services that extend this one.
     *
     * @param Character $character
     * @return Character
     */
    protected function updateCharacterMapPosition(Character $character): Character
    {
        $map = $character->map;

        $map->update([
            'character_position_x' => $this->x,
            'character_position_y' => $this->y,
        ]);

        return $character->refresh();
    }

    /**
     * Update the last walked time of the Character's kingdom at the coordinates.
     *
     * @param Character $character
     * @return void
     */
    protected function updateKingdomOwnedKingdom(Character $character): void
    {
        $mapId = $character->map->game_map_id;

        Kingdom::where('x_position', $this->x)
            ->where('y_position', $this->y)
            ->where('character_id', $character->id)
            ->where('game_map_id', $mapId)
            ->update([
                'last_walked' => now(),
            ]);
    }

    /**
     * Roll whether the move awakens a celestial.
     *
     * @return bool
     */
    protected function awakensCelestial(): bool
    {
        if (Cache::has('celestial-spawn-rate')) {
            return $this->chanceCalculator->passesPercentage(ceil(100 * Cache::get('celestial-spawn-rate')));
        }

        return $this->chanceCalculator->passesPercentage(0.4, 2.0);
    }

    /**
     * Determine whether the coordinates being travelled to exist on the map grid.
     *
     * @return bool
     */
    protected function validateCoordinates(): bool
    {
        $coordinates = $this->coordinatesCache->getFromCache();

        if (! in_array($this->x, $coordinates['x']) || ! in_array($this->y, $coordinates['y'])) {
            return false;
        }

        return true;
    }

    /**
     * Return the location at the coordinates being travelled to, or null when there is none.
     *
     * @param Character $character
     * @return Location|null
     */
    protected function getLocationForCoordinates(Character $character): ?Location
    {
        $gameMapId = $character->map->game_map_id;

        return Location::where('x', $this->x)->where('y', $this->y)->where('game_map_id', $gameMapId)->first();
    }

    /**
     * Determine whether the Character can enter the location, sending the refusal message when not.
     *
     * @param Character $character
     * @param Location $location
     * @return bool
     */
    protected function canPlayerEnterLocation(Character $character, Location $location): bool
    {
        if ($this->sendAutomationRestrictionMessage($character, AutomationRestrictionService::ENTER_LOCATION, $location)) {

            return false;
        }

        $item = Item::where('id', $location->required_quest_item_id)->first();

        if (! is_null($item)) {
            $slot = $character->inventory->slots()->where('item_id', $item->id)->first();

            if (is_null($slot)) {
                event(new ServerMessageEvent($character->user, 'Cannot enter this location without a '.$item->name));

                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether the Character can walk on the tile being travelled to for the map's water type.
     *
     * @param Character $character
     * @return bool
     */
    protected function canPlayerMoveToLocation(Character $character): bool
    {
        $gameMap = $character->map->gameMap;

        $this->mapTileValue = $this->mapTileValue->setUp($character, $gameMap);

        if ($gameMap->mapType()->isSurface() || $gameMap->mapType()->isLabyrinth()) {
            return $this->mapTileValue->canWalkOnWater($this->x, $this->y);
        }

        if ($gameMap->mapType()->isDungeons()) {
            return $this->mapTileValue->canWalkOnDeathWater($this->x, $this->y);
        }

        if ($gameMap->mapType()->isHell()) {
            return $this->mapTileValue->canWalkOnMagma($this->x, $this->y);
        }

        if ($gameMap->mapType()->isTheIcePlane()) {
            return $this->mapTileValue->canWalkOnIcePlaneIce($this->x, $this->y);
        }

        if ($gameMap->mapType()->isPurgatory()) {
            return $this->mapTileValue->canWalkOnPurgatoryWater($this->x, $this->y);
        }

        if ($gameMap->mapType()->isTwistedMemories()) {
            return $this->mapTileValue->canWalkOnTwistedMemoriesWater($this->x, $this->y);
        }

        if ($gameMap->mapType()->isDelusionalMemories()) {
            return $this->mapTileValue->canWalkOnDelusionalMemoriesWater($this->x, $this->y);
        }

        return true;
    }

    /**
     * Send the Character the message for the tile they cannot walk on.
     *
     * @param Character $character
     * @return void
     */
    protected function generateCannotWalkServerMessage(Character $character): void
    {
        $gameMap = $character->map->gameMap;

        if ($gameMap->mapType()->isSurface() || $gameMap->mapType()->isLabyrinth()) {
            $this->createServerMessageForCannotWalk($character->user);

            return;
        }

        if ($gameMap->mapType()->isDungeons()) {
            $this->createServerMessageForCannotWalk($character->user);

            return;
        }

        if ($gameMap->mapType()->isHell()) {
            $this->createServerMessageForCannotWalk($character->user);

            return;
        }

        if ($gameMap->mapType()->isTheIcePlane()) {
            $this->createServerMessageForCannotWalk($character->user);

            return;
        }

        if ($gameMap->mapType()->isDelusionalMemories()) {
            $this->createServerMessageForCannotWalk($character->user);
        }

        if ($gameMap->mapType()->isPurgatory()) {
            event(new ServerMessageEvent($character->user, 'You would slip away into the void if you tried to go that way, child!'));
        }

        if ($gameMap->mapType()->isTwistedMemories()) {
            event(new ServerMessageEvent($character->user, 'Your own memories would become too distorted and you would be lost to your darkness child!'));
        }
    }

    /**
     * Send the missing quest item message for a tile the user cannot walk on.
     *
     * @param User $user
     * @return void
     */
    private function createServerMessageForCannotWalk(User $user): void
    {
        event(new ServerMessageEvent($user, 'You are missing a specific quest item for that. Click the map name under the map to see what item you need.'));
    }
}
