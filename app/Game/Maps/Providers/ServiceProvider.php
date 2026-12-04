<?php

namespace App\Game\Maps\Providers;

use App\Game\Battle\Services\ConjureService;
use App\Game\Character\CharacterSheet\Transformers\CharacterSheetBaseInfoTransformer;
use App\Game\Core\Chance\ChanceCalculator;
use App\Game\Core\Services\GameTimerService;
use App\Game\Maps\Cache\CoordinatesCache;
use App\Game\Maps\Calculations\DistanceCalculation;
use App\Game\Maps\Contracts\CoordinatesQuery;
use App\Game\Maps\Services\CoordinatesQueryService;
use App\Game\Maps\Services\MovementService;
use App\Game\Maps\Services\PortService;
use App\Game\Maps\Services\SetSailService;
use App\Game\Maps\Services\TeleportService;
use App\Game\Maps\Services\TraverseService;
use App\Game\Maps\Services\UpdateRaidMonsters;
use App\Game\Maps\Services\WalkingService;
use App\Game\Maps\Values\MapTileValue;
use App\Game\Monsters\Services\MonsterListService;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;
use League\Fractal\Manager;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(CoordinatesQuery::class, function ($app) {
            return new CoordinatesQueryService($app->make(CoordinatesCache::class));
        });

        $this->app->bind(PortService::class, function ($app) {
            return new PortService($app->make(DistanceCalculation::class));
        });

        $this->app->bind(TeleportService::class, function ($app) {
            return new TeleportService(
                $app->make(MapTileValue::class),
                $app->make(CoordinatesCache::class),
                $app->make(ConjureService::class),
                $app->make(MovementService::class),
                $app->make(TraverseService::class),
                $app->make(MonsterListService::class),
                $app->make(ChanceCalculator::class),
                $app->make(Manager::class),
                $app->make(CharacterSheetBaseInfoTransformer::class),
                $app->make(GameTimerService::class),
            );
        });

        $this->app->bind(WalkingService::class, function ($app) {
            return new WalkingService(
                $app->make(MapTileValue::class),
                $app->make(CoordinatesCache::class),
                $app->make(ConjureService::class),
                $app->make(MovementService::class),
                $app->make(TraverseService::class),
                $app->make(MonsterListService::class),
                $app->make(ChanceCalculator::class),
            );
        });

        $this->app->bind(UpdateRaidMonsters::class, function ($app) {
            return new UpdateRaidMonsters(
                $app->make(MapTileValue::class),
                $app->make(CoordinatesCache::class),
                $app->make(ConjureService::class),
                $app->make(MovementService::class),
                $app->make(TraverseService::class),
                $app->make(MonsterListService::class),
                $app->make(ChanceCalculator::class),
            );
        });

        $this->app->bind(SetSailService::class, function ($app) {
            return new SetSailService(
                $app->make(MapTileValue::class),
                $app->make(CoordinatesCache::class),
                $app->make(ConjureService::class),
                $app->make(MovementService::class),
                $app->make(PortService::class),
                $app->make(TraverseService::class),
                $app->make(MonsterListService::class),
                $app->make(ChanceCalculator::class),
            );
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
