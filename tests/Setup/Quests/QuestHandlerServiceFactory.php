<?php

namespace Tests\Setup\Quests;

use App\Game\BattleRewardProcessing\Services\BattleRewardProcessingQueueManager;
use App\Game\Factions\FactionLoyalty\Services\UpdateFactionLoyaltyService;
use App\Game\Maps\Validation\CanTravelToMap;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Messages\Builders\NpcServerMessageBuilder;
use App\Game\Quests\Handlers\NpcQuestRewardHandler;
use App\Game\Quests\Handlers\NpcQuestsHandler;
use App\Game\Quests\Services\BuildQuestCacheService;
use App\Game\Quests\Services\QuestHandlerService;
use App\Game\Quests\Transformers\QuestTransformer;
use League\Fractal\Manager;
use Tests\Setup\Monster\BuildMonsterCacheServiceFactory;

class QuestHandlerServiceFactory
{
    /**
     * Build a real QuestHandlerService with the given map validation boundaries and real remaining collaborators.
     *
     * @param CanTravelToMap $canTravelToMap
     * @param MapTileValue $mapTileValue
     * @return QuestHandlerService
     */
    public function build(CanTravelToMap $canTravelToMap, MapTileValue $mapTileValue): QuestHandlerService
    {
        $npcServerMessageBuilder = new NpcServerMessageBuilder;

        return new QuestHandlerService(
            new NpcQuestsHandler(
                $npcServerMessageBuilder,
                new NpcQuestRewardHandler($npcServerMessageBuilder, new UpdateFactionLoyaltyService),
            ),
            $canTravelToMap,
            $mapTileValue,
            new BuildQuestCacheService(new QuestTransformer, new Manager),
            new BattleRewardProcessingQueueManager,
            (new BuildMonsterCacheServiceFactory)->build(),
        );
    }
}
