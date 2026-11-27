<?php

namespace App\Game\Quests\Services;

use App\Flare\Models\Character;
use App\Flare\Models\Event;
use App\Flare\Models\Npc;
use App\Flare\Models\Quest;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestPriority;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Services\BattleRewardProcessingQueueManager;
use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilder;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Events\Values\EventType;
use App\Game\Maps\Events\UpdateMap;
use App\Game\Maps\Events\UpdateMonsterList;
use App\Game\Maps\Events\UpdateRaidMonsters;
use App\Game\Maps\Validation\CanTravelToMap;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Events\ServerMessageEvent;
use App\Game\Monsters\Services\BuildMonsterCacheService;
use App\Game\Monsters\Values\MonsterCacheKey;
use App\Game\Quests\Handlers\NpcQuestsHandler;
use App\Game\Quests\Traits\QuestDetails;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class QuestHandlerService
{
    use QuestDetails, ResponseBuilder;

    private string $bailMessage = '';

    private NpcQuestsHandler $npcQuestsHandler;

    private CanTravelToMap $canTravelToMap;

    private MapTileValue $mapTileValue;

    private BuildQuestCacheService $buildQuestCacheService;

    /**
     * @param NpcQuestsHandler $npcQuestsHandler
     * @param CanTravelToMap $canTravelToMap
     * @param MapTileValue $mapTileValue
     * @param BuildQuestCacheService $buildQuestCacheService
     * @param BattleRewardProcessingQueueManager $battleRewardProcessingQueueManager
     * @param BuildMonsterCacheService $buildMonsterCacheService
     */
    public function __construct(
        NpcQuestsHandler $npcQuestsHandler,
        CanTravelToMap $canTravelToMap,
        MapTileValue $mapTileValue,
        BuildQuestCacheService $buildQuestCacheService,
        private readonly BattleRewardProcessingQueueManager $battleRewardProcessingQueueManager,
        private readonly BuildMonsterCacheService $buildMonsterCacheService,
    ) {

        $this->npcQuestsHandler = $npcQuestsHandler;
        $this->canTravelToMap = $canTravelToMap;
        $this->mapTileValue = $mapTileValue;
        $this->buildQuestCacheService = $buildQuestCacheService;
    }

    /**
     * Fetch the npc quest handler instance.
     *
     * @return NpcQuestsHandler
     */
    public function npcQuestsHandler(): NpcQuestsHandler
    {
        return $this->npcQuestsHandler;
    }

    /**
     * Should we bail on the quest?
     *
     * @param Character $character
     * @param Quest $quest
     * @return bool
     */
    public function shouldBailOnQuest(Character $character, Quest $quest): bool
    {
        $completedQuests = $character->questsCompleted->pluck('quest_id')->toArray();

        if (! is_null($quest->only_for_event)) {
            $event = Event::where('type', $quest->only_for_event)->first();

            if (is_null($event)) {
                $this->bailMessage = 'This quest can only be done during a special event.';

                return true;
            }
        }

        if (! $this->validateParentQuest($quest, $completedQuests)) {
            $this->bailMessage = 'You must finish the parent quest first ...';

            return true;
        }

        if ($character->times_reincarnated < $quest->reincarnated_times) {
            $this->bailMessage = 'You must reincarnate more times before completing this quest.';

            return true;
        }

        if ($this->questRequiresItem($quest)) {
            $foundItem = $this->fetchRequiredItem($quest, $character);

            if (is_null($foundItem)) {
                $this->bailMessage = 'You are missing a required item. Check the Required To Complete tab.';

                return true;
            }
        }

        if ($this->questRequiresSecondaryItem($quest)) {
            $secondaryItem = $this->fetchSecondaryRequiredItem($quest, $character);

            if (is_null($secondaryItem)) {
                $this->bailMessage = 'You are missing a secondary required item. Check the Required To Complete tab.';

                return true;
            }
        }

        if ($this->questHasCurrenciesRequirement($quest)) {
            if (! $this->canPay($character, $quest)) {
                $this->bailMessage = 'You don\'t have the currencies required. Check the Required To Complete tab.';

                return true;
            }
        }

        if ($this->questRequiresPlaneAccess($quest)) {
            if (! $this->hasPlaneAccess($quest, $character)) {
                $this->bailMessage = 'You do not have proper plane access to finish this quest. Check the Required To Complete tab.';

                return true;
            }
        }

        if ($this->questHasFactionRequirement($quest)) {
            if (! $this->hasMetFactionRequirement($character, $quest)) {
                $this->bailMessage = 'You are missing the required Faction Level needed to complete this quest. Check the Required To Complete tab.';

                return true;
            }
        }

        if ($this->questHasFactionLoyaltyRequirement($quest)) {
            if (! $this->hasMetFactionLoyaltyRequirements($quest, $character)) {
                $this->bailMessage = 'There is an NPC on this map who requires you to assist them with their tasks to increase their Faction Loyalty. Click the Required To Complete tab.';

                return true;
            }
        }

        if (! $this->hasCompletedRequiredQuest($character, $quest)) {
            $this->bailMessage = 'You need to complete another quest before handing this one in. Check the Required To Complete tab.';

            return true;
        }

        if (! $this->hasCompletedRequiredQuestChain($character, $quest)) {
            $this->bailMessage = 'You need to complete all the quests in the specified chain before handing this one in.';

            return true;
        }

        return false;
    }

    /**
     * Move the character to the Quest NPC location.
     *
     * @param Character $character
     * @param Npc $npc
     * @return array|Character
     */
    public function moveCharacter(Character $character, Npc $npc): array|Character
    {
        $oldMapDetails = $character->map;
        $mapChanged = false;

        if ($npc->game_map_id !== $character->map->game_map_id) {
            if (! $this->canTravelToMap->canTravel($npc->game_map_id, $character)) {
                return $this->errorResult('You are missing the required quest item to travel to this NPC. Check NPC Access Requirements Section above.');
            }

            $character->map()->update(['game_map_id' => $npc->game_map_id]);

            $character = $character->refresh();
            $mapChanged = true;
        }

        $character = $character->refresh();

        $this->mapTileValue->setUp($character, $character->map->gameMap);

        if (! $this->mapTileValue->canWalk($npc->x_position, $npc->y_position)) {
            $character->map->update(['game_map_id' => $oldMapDetails->game_map_id]);

            return $this->errorResult('You can traverse to the NPC, but not move to their location as you are
            missing a required item. Click the map name under the NPC name above, to see what items you need to travel to this NPC.');
        }

        $character->map()->update([
            'character_position_x' => $npc->x_position,
            'character_position_y' => $npc->y_position,
        ]);

        $character = $character->refresh();

        if ($oldMapDetails->gameMap->id !== $character->map->gameMap->id) {
            event(new ServerMessageEvent($character->user, 'You were moved (at no gold cost or time out) from: '.$oldMapDetails->gameMap->name.' to: '.$character->map->gameMap->name.' in order to hand in the quest.'));
        }

        event(new UpdateMap($character->user));

        if ($mapChanged) {
            CharacterAttackTypesCacheBuilder::dispatch($character);

            event(new UpdateCharacterBaseDetailsEvent($character));

            broadcast(new WhosPlayingStatisticsUpdated);
        }

        $this->updateMapDetails($character);

        return $character;
    }

    /**
     * Update the character map details after Quest movement.
     *
     * @param Character $character
     * @return void
     */
    private function updateMapDetails(Character $character): void
    {
        $monsters = $this->resolveMapMonsterDataset($character);

        event(new UpdateMonsterList($monsters, $character->user));

        event(new UpdateRaidMonsters([], $character->user));
    }

    /**
     * Resolve the Character's current Game Map's canonical Monster dataset, repairing only
     * that Map's cache entry on a miss rather than rebuilding every Map.
     *
     * @param Character $character
     * @return array
     */
    private function resolveMapMonsterDataset(Character $character): array
    {
        $gameMap = $character->map->gameMap;
        $dataset = Cache::get(MonsterCacheKey::forGameMap($gameMap->id));

        if (! is_null($dataset)) {
            return $dataset;
        }

        return $this->buildMonsterCacheService->rebuildMapCache($gameMap);
    }

    /**
     * Complete and hand in the Quest for the character.
     *
     * @param Character $character
     * @param Quest $quest
     * @return array
     */
    public function handInQuest(Character $character, Quest $quest)
    {
        $this->npcQuestsHandler->consumeQuestRequirements($character, $quest);
        $this->npcQuestsHandler->questRewardHandler()->createquestQuestLog($character, $quest);

        $sourceType = is_null($quest->raid_id)
            ? BattleRewardRequestSourceType::QUEST
            : BattleRewardRequestSourceType::RAID_QUEST;

        $enqueueResult = $this->battleRewardProcessingQueueManager->enqueue(
            $character,
            BattleRewardRequestPriority::FIRST,
            $sourceType,
            implode(':', [$sourceType->value, $character->id, $quest->id]),
            [
                'character_id' => $character->id,
                'quest_id' => $quest->id,
            ],
        );

        if (! $enqueueResult->successful()) {
            $failure = $enqueueResult->failure();

            Log::channel('reward_processing')->error('Quest reward enqueue failed.', [
                'character_id' => $character->id,
                'quest_id' => $quest->id,
                'source_type' => $sourceType->value,
                'exception_class' => is_null($failure) ? null : $failure::class,
                'exception_message' => $failure?->getMessage(),
            ]);

            return $this->errorResult('Your quest reward could not be queued right now. Please try handing in this quest again.');
        }

        $character = $character->refresh();

        $quests = $this->buildQuestCacheService->getRegularQuests();
        $raidQuests = $this->buildQuestCacheService->fetchActiveRaidQuests();

        return $this->successResult([
            'completed_quests' => $character->questsCompleted()->pluck('quest_id'),
            'player_plane' => $character->map->gameMap->name,
            'quests' => $quests,
            'raid_quests' => $raidQuests,
            'is_winter_event' => Event::where('type', EventType::WINTER_EVENT)->count() > 0,
            'is_delusional_memories' => Event::where('type', EventType::DELUSIONAL_MEMORIES_EVENT)->count() > 0,
        ]);
    }

    /**
     * get the bail reason.
     *
     * @return string
     */
    public function getBailMessage(): string
    {
        return $this->bailMessage;
    }
}
