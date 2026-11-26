<?php

namespace App\Game\Maps\Services;

use App\Flare\Models\Character;
use App\Flare\Models\Event;
use App\Flare\Models\GameMap;
use App\Flare\Models\Kingdom;
use App\Flare\Models\Location;
use App\Flare\Models\Map;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilderWithDeductions;
use App\Game\Character\Builders\AttackBuilders\Services\BuildCharacterAttackTypes;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Character\CharacterSheet\Transformers\CharacterSheetBaseInfoTransformer;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Events\UpdateBaseCharacterInformation;
use App\Game\Core\Items\Values\ItemEffectType;
use App\Game\Gems\Progression\Services\CharacterAreaGemEffectService;
use App\Game\Maps\Events\MoveTimeOutEvent;
use App\Game\Maps\Events\UpdateMap;
use App\Game\Maps\Events\UpdateMonsterList;
use App\Game\Maps\Jobs\UpdateMapLocationsJob;
use App\Game\Maps\Services\Common\UpdateRaidMonstersForLocation;
use App\Game\Maps\Values\MapName;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Messages\Events\ServerMessageEvent;
use App\Game\Messages\Types\MovementMessageTypes;
use App\Game\Monsters\Services\BuildMonsterCacheService;
use App\Game\Monsters\Services\MonsterListService;
use App\Game\Monsters\Transformers\MonsterTransformer;
use App\Game\Monsters\Values\MonsterCacheKey;
use Facades\App\Game\Maps\Cache\CoordinatesCache;
use Facades\App\Game\Messages\Handlers\ServerMessageHandler;
use Illuminate\Support\Facades\Cache;
use League\Fractal\Manager;
use League\Fractal\Resource\Item;

class TraverseService
{
    use UpdateRaidMonstersForLocation;

    /**
     * @param Manager $manager
     * @param CharacterSheetBaseInfoTransformer $characterSheetBaseInfoTransformer
     * @param BuildCharacterAttackTypes $buildCharacterAttackTypes
     * @param MonsterTransformer $monsterTransformer
     * @param MonsterListService $monsterListService
     * @param LocationService $locationService
     * @param MapTileValue $mapTileValue
     * @param RandomNumberGenerator $randomNumberGenerator
     * @param CharacterAreaGemEffectService $characterAreaGemEffectService
     * @param BuildMonsterCacheService $buildMonsterCacheService
     */
    public function __construct(
        private readonly Manager $manager,
        private readonly CharacterSheetBaseInfoTransformer $characterSheetBaseInfoTransformer,
        private readonly BuildCharacterAttackTypes $buildCharacterAttackTypes,
        private readonly MonsterTransformer $monsterTransformer,
        private readonly MonsterListService $monsterListService,
        private readonly LocationService $locationService,
        private readonly MapTileValue $mapTileValue,
        private readonly RandomNumberGenerator $randomNumberGenerator,
        private readonly CharacterAreaGemEffectService $characterAreaGemEffectService,
        private readonly BuildMonsterCacheService $buildMonsterCacheService,
    ) {}

    /**
     * Determine whether the Character can travel to the given Game Map.
     *
     * @param int $mapId
     * @param Character $character
     * @return bool
     */
    public function canTravel(int $mapId, Character $character): bool
    {
        $gameMap = GameMap::find($mapId);

        if (is_null($gameMap)) {
            return false;
        }

        if ($gameMap->isGeneratedGemMap() || ! $gameMap->can_traverse) {
            return false;
        }

        $requiredItemEffect = $this->resolveRequiredItemEffect($gameMap->mapType());

        if (! is_null($requiredItemEffect)) {
            return $character->inventory->slots()
                ->whereHas('item', function ($query) use ($requiredItemEffect) {
                    $query->where('effect', $requiredItemEffect->value);
                })
                ->exists();
        }

        if (! is_null($gameMap->only_during_event_type)) {
            return Event::where('type', $gameMap->only_during_event_type)->exists();
        }

        return $gameMap->name === 'Surface';
    }

    /**
     * Resolve the quest item effect a Character needs to enter the given Map type, or null when none is required.
     *
     * @param MapName $mapName
     * @return ItemEffectType|null
     */
    private function resolveRequiredItemEffect(MapName $mapName): ?ItemEffectType
    {
        return match (true) {
            $mapName->isLabyrinth() => ItemEffectType::LABYRINTH,
            $mapName->isDungeons() => ItemEffectType::DUNGEON,
            $mapName->isShadowPlane() => ItemEffectType::SHADOW_PLANE,
            $mapName->isHell() => ItemEffectType::HELL,
            $mapName->isPurgatory() => ItemEffectType::PURGATORY,
            default => null,
        };
    }

    /**
     * Travel to another plane of existence.
     *
     * @param int $mapId
     * @param Character $character
     * @return void
     */
    public function travel(int $mapId, Character $character): void
    {
        $this->updateCharacterTimeOut($character);

        $oldMap = $character->map->gameMap;

        $this->updateCharactersPosition($character, $mapId);

        $character = $character->refresh();

        $this->updateMap($character);
        $this->updateActions($mapId, $character, $oldMap);
        $this->updateKingdomOwnedKingdom($character);

        $character = $character->refresh();

        $location = $this->getLocationForCoordinates($character);

        $this->updateMonstersList($character, $location);

        $message = 'You have traveled to: '.$character->map->gameMap->name;

        ServerMessageHandler::handleMessage($character->user, MovementMessageTypes::PLANE_TRANSFER, $message);

        $gameMap = $character->map->gameMap;

        if (! $gameMap->isGeneratedGemMap()) {
            $this->sendPlaneNarrativeMessages($character, $gameMap);
        }

        event(new UpdateCharacterStatus($character));
    }

    /**
     * Send the narrative server message and global message for a Shadow Plane, Hell, Purgatory, The Ice Plane, Twisted Memories or Delusional Memories destination.
     *
     * @param Character $character
     * @param GameMap $gameMap
     * @return void
     */
    private function sendPlaneNarrativeMessages(Character $character, GameMap $gameMap): void
    {
        if ($gameMap->mapType()->isShadowPlane()) {
            $message = 'As you enter into the Shadow Plane, all you see for miles around are
            shadowy figures moving across the land. The color of the land is grey and lifeless. But you
            feel the presence of death as it creeps ever closer.
            (Characters can walk on water here.)';

            event(new ServerMessageEvent($character->user, $message));

            event(new GlobalMessageEvent('The gates have opened for: '.$character->name.'. They have entered the realm of shadows!'));
        }

        if ($gameMap->mapType()->isHell()) {
            $message = 'The stench of sulfur fills your nose. The heat of the magma oceans bathes over you. Demonic shadows and figures move about the land. Tormented souls cry out in anguish!';

            event(new ServerMessageEvent($character->user, $message));

            event(new GlobalMessageEvent('Hell\'s gates swing wide for: '.$character->name.'. May the light of The Poet, be their guide through such darkness!'));
        }

        if ($gameMap->mapType()->isPurgatory()) {
            $message = 'The silence of death fills your very being and chills you to bone. Nothing moves amongst the decay and death of this land.';

            event(new ServerMessageEvent($character->user, $message));

            event(new GlobalMessageEvent('Thunder claps in the sky: '.$character->name.' has called forth The Creator\'s gates of despair! The Creator is Furious! "Hear me, child! I shall face you in the depths of my despair and crush the soul from your bones!" the lands fall silent, the children no longer have faith and the fabric of time rips open...'));
        }

        if ($gameMap->mapType()->isTheIcePlane()) {
            $message = 'The air becomes bitter and cold, the ice starts to form on the ground around you. Everything seems so frozen in place.';

            event(new ServerMessageEvent($character->user, $message));

            event(new GlobalMessageEvent('"Have you seen my son?" the call of the Ice Queen is heard across the lands of Tlessa. The Poet turns in his study: "So she has breached our reality."'));
        }

        if ($gameMap->mapType()->isTwistedMemories()) {
            $message = 'Your mind becomes a fog as you enter a land where even your own thoughts twist into a darkness never experienced by mortals.';

            event(new ServerMessageEvent($character->user, $message));

            event(new GlobalMessageEvent('"She is the reason the world is trapped in these lies." '.$character->name.' enters into a place where their own heart becomes a memory that is twisted into hate.'));
        }

        if ($gameMap->mapType()->isDelusionalMemories()) {
            $message = 'The delusions of a mad man are heavy on the air here ...';

            event(new ServerMessageEvent($character->user, $message));

            event(new GlobalMessageEvent('"Fliniguss has gone mad."  the Red Hawk Soldier states. "Help us put him down!" '.$character->name.' enters into a place where the war of the ages past never ended.'));
        }
    }

    /**
     * Return the Location at the Character's current coordinates, or null when there is none.
     *
     * @param Character $character
     * @return Location|null
     */
    private function getLocationForCoordinates(Character $character): ?Location
    {
        $gameMapId = $character->map->game_map_id;

        return Location::where('x', $character->map->character_position_x)->where('y', $character->map->character_position_y)->where('game_map_id', $gameMapId)->first();
    }

    /**
     * Update the last walked time of the Character's Kingdom at their current position.
     *
     * @param Character $character
     * @return void
     */
    private function updateKingdomOwnedKingdom(Character $character): void
    {
        Kingdom::where('x_position', $character->map->character_position_x)
            ->where('y_position', $character->map->character_position_y)
            ->where('character_id', $character->id)
            ->where('game_map_id', $character->map->game_map_id)
            ->update([
                'last_walked' => now(),
            ]);
    }

    /**
     * Place the Character on a walkable, enterable tile of the destination Game Map.
     *
     * @param Character $character
     * @param int $mapId
     * @return void
     */
    private function updateCharactersPosition(Character $character, int $mapId): void
    {
        $destinationGameMap = GameMap::find($mapId);

        if (is_null($destinationGameMap)) {
            return;
        }

        $cache = CoordinatesCache::getFromCache();

        $xCoordinates = $cache['x'];
        $yCoordinates = $cache['y'];

        $xMaxIndex = count($xCoordinates) - 1;
        $yMaxIndex = count($yCoordinates) - 1;

        $this->mapTileValue->setUp($character, $destinationGameMap);

        $candidateX = $xCoordinates[$this->randomNumberGenerator->numberBetween(0, $xMaxIndex)];
        $candidateY = $yCoordinates[$this->randomNumberGenerator->numberBetween(0, $yMaxIndex)];

        $didReroll = false;

        while (! $this->isEnterableTile($candidateX, $candidateY, $mapId)) {
            $didReroll = true;

            $candidateX = $xCoordinates[$this->randomNumberGenerator->numberBetween(0, $xMaxIndex)];
            $candidateY = $yCoordinates[$this->randomNumberGenerator->numberBetween(0, $yMaxIndex)];
        }

        $character->map()->update([
            'game_map_id' => $mapId,
            'character_position_x' => $candidateX,
            'character_position_y' => $candidateY,
        ]);

        if ($didReroll) {
            ServerMessageHandler::handleMessage($character->user, MovementMessageTypes::MOVE_LOCATION, 'Your character was moved as you are missing the appropriate quest item or were not allowed to enter the area.');
        }
    }

    /**
     * Determine whether the Character can walk onto and enter the given tile of the destination Game Map.
     *
     * @param int $candidateX
     * @param int $candidateY
     * @param int $mapId
     * @return bool
     */
    private function isEnterableTile(int $candidateX, int $candidateY, int $mapId): bool
    {
        if (! $this->mapTileValue->canWalk($candidateX, $candidateY)) {
            return false;
        }

        $location = Location::where('x', $candidateX)
            ->where('y', $candidateY)
            ->where('game_map_id', $mapId)
            ->first();

        return is_null($location) || $location->can_players_enter;
    }

    /**
     * Set the movement timeout for the Character and send the timeout to the client.
     *
     * @param Character $character
     * @return void
     */
    private function updateCharacterTimeOut(Character $character): void
    {
        $character->update([
            'can_move' => false,
            'can_move_again_at' => now()->addSeconds(10),
        ]);

        $character = $character->refresh();

        event(new UpdateCharacterStatus($character));

        event(new MoveTimeOutEvent($character, 10, false, true));
    }

    /**
     * Rebuild the Character's attack data for the new plane and send the updated character sheet, map details and Monster list to the client.
     *
     * @param int $mapId
     * @param Character $character
     * @param GameMap $oldGameMap
     * @return void
     */
    public function updateActions(int $mapId, Character $character, GameMap $oldGameMap): void
    {
        $user = $character->user;
        $gameMap = GameMap::find($mapId);

        $this->updateActionsForMap($gameMap, $oldGameMap, $character);

        $monsters = $this->monsterListService->getMonstersForCharacterAsList($character);

        $characterBaseStats = new Item($character, $this->characterSheetBaseInfoTransformer);

        $characterBaseStats = $this->manager->createData($characterBaseStats)->toArray();

        event(new UpdateBaseCharacterInformation($user, $characterBaseStats));

        event(new UpdateCharacterBaseDetailsEvent($character));

        event(new UpdateMonsterList($monsters, $user));
    }

    /**
     * Queue an attack type cache rebuild with the new Game Map's reduction and the Character's gem reduction when either Game Map type applies a reduction or the gem reduction is positive.
     *
     * @param GameMap $gameMap
     * @param GameMap $oldGameMap
     * @param Character $character
     * @return void
     */
    private function updateActionsForMap(GameMap $gameMap, GameMap $oldGameMap, Character $character): void
    {
        $gemReduction = $this->characterAreaGemEffectService->resolveForCharacter($character)->characterPowerReduction();

        if ($this->isCharacterReductionMapType($gameMap)) {
            $this->updateActionTypeCache($character, ($gameMap->character_attack_reduction ?? 0.0) + $gemReduction);

            return;
        }

        if ($this->isCharacterReductionMapType($oldGameMap)) {
            $this->updateActionTypeCache($character, $gemReduction);

            return;
        }

        if ($gemReduction > 0.0) {
            $this->updateActionTypeCache($character, $gemReduction);
        }
    }

    /**
     * Determine whether the given Game Map belongs to the closed set of Map types that apply a
     * Character attack reduction (Shadow Plane, Hell, Purgatory, The Ice Plane, Twisted Memories,
     * and Delusional Memories).
     *
     * @param GameMap $gameMap
     * @return bool
     */
    private function isCharacterReductionMapType(GameMap $gameMap): bool
    {
        return $gameMap->mapType()->isShadowPlane()
            || $gameMap->mapType()->isHell()
            || $gameMap->mapType()->isPurgatory()
            || $gameMap->mapType()->isTheIcePlane()
            || $gameMap->mapType()->isTwistedMemories()
            || $gameMap->mapType()->isDelusionalMemories();
    }

    /**
     * Resolve the effective Monster dataset for the destination Game Map after a traversal.
     *
     * @param Map $characterMap
     * @param int $mapId
     * @return array
     */
    private function getMonstersForMap(Map $characterMap, int $mapId): array
    {
        $canAccessPurgatory = $characterMap->character->inventory->slots->where('items.effect', ItemEffectType::PURGATORY->value)->count() > 0;

        $monsters = $this->resolveMapMonsterDataset($mapId);

        if ($characterMap->gameMap->only_during_event_type) {
            if ($canAccessPurgatory) {
                $monsters = $monsters['regular'];
            } else {
                $monsters = $monsters['easier'];
            }
        }

        return $monsters;
    }

    /**
     * Resolve the destination Game Map's canonical Monster dataset, repairing only
     * that Map's cache entry on a miss rather than rebuilding every Map.
     *
     * @param int $mapId
     * @return array
     */
    private function resolveMapMonsterDataset(int $mapId): array
    {
        $dataset = Cache::get(MonsterCacheKey::forGameMap($mapId));

        if (! is_null($dataset)) {
            return $dataset;
        }

        return $this->buildMonsterCacheService->rebuildMapCache(GameMap::find($mapId));
    }

    /**
     * Queue a rebuild of the Character's attack type cache with the given deduction.
     *
     * @param Character $character
     * @param float $deduction
     * @return void
     */
    private function updateActionTypeCache(Character $character, float $deduction): void
    {
        CharacterAttackTypesCacheBuilderWithDeductions::dispatch($character, $deduction)->delay(now()->addSeconds(2));
    }

    /**
     * Queue the map location refresh and send the map update for the new plane.
     *
     * @param Character $character
     * @return void
     */
    private function updateMap(Character $character): void
    {
        UpdateMapLocationsJob::dispatch($character->id)->delay(now()->addSecond());

        event(new UpdateMap($character->user, false));
    }
}
