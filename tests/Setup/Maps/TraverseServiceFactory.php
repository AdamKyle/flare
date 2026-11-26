<?php

namespace Tests\Setup\Maps;

use App\Game\Core\Chance\PhpRandomNumberGenerator;
use App\Game\Gems\Progression\Services\CharacterAreaGemEffectService;
use App\Game\Gems\Progression\Services\GemProgressionEffectService;
use App\Game\Gems\Services\AreaGemEffectService;
use App\Game\Maps\Services\TraverseService;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Monsters\Services\BuildMonsterCacheService;
use App\Game\Monsters\Services\CharacterGemMonsterCacheService;
use App\Game\Monsters\Services\MonsterCacheRevisionService;
use App\Game\Monsters\Services\MonsterListService;
use App\Game\Monsters\Transformers\MonsterTransformer;
use League\Fractal\Manager;
use Tests\Setup\Character\CharacterSheetBaseInfoTransformerFactory;

class TraverseServiceFactory
{
    /**
     * Build a real TraverseService instance with real production collaborators for tests.
     */
    public function build(): TraverseService
    {
        $manager = new Manager;
        $areaGemEffectService = new AreaGemEffectService;
        $characterAreaGemEffectService = new CharacterAreaGemEffectService($areaGemEffectService, new GemProgressionEffectService);
        $monsterTransformer = new MonsterTransformer;
        $monsterCacheRevisionService = new MonsterCacheRevisionService;
        $buildMonsterCacheService = new BuildMonsterCacheService(
            $manager,
            $monsterTransformer,
            $areaGemEffectService,
            $monsterCacheRevisionService,
        );
        $monsterListService = new MonsterListService(
            $buildMonsterCacheService,
            new CharacterGemMonsterCacheService(
                $areaGemEffectService,
                $characterAreaGemEffectService,
                $monsterCacheRevisionService,
                $monsterTransformer,
                $manager,
            ),
        );

        return new TraverseService(
            $manager,
            (new CharacterSheetBaseInfoTransformerFactory)->build(),
            $monsterListService,
            new MapTileValue,
            new PhpRandomNumberGenerator,
            $characterAreaGemEffectService,
        );
    }
}
