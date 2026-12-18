<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The root controller namespace for the web and api route files; protected because the parent RouteServiceProvider declares it.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';

    /**
     * Configure the application's rate limiters and boot the route provider.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        parent::boot();
    }

    /**
     * Register the application's custom rate limiters, each counted per player.
     *
     * @return void
     */
    private function configureRateLimiting(): void
    {
        $limitsPerMinute = [
            'chat' => 25,
            'fighting' => 100,
            'crafting' => 100,
            'enchanting' => 100,
            'moving' => 100,
        ];

        foreach ($limitsPerMinute as $limiterName => $perMinute) {
            RateLimiter::for($limiterName, function (Request $request) use ($perMinute) {
                return Limit::perMinute($perMinute)->by($request->user()->id);
            });
        }
    }

    /**
     * Register every route file in the order the application matches them.
     *
     * @return void
     */
    public function map(): void
    {
        foreach ($this->routeFiles() as [$prefix, $middleware, $namespace, $routeFile]) {
            $this->mapRouteFile($prefix, $middleware, $namespace, $routeFile);
        }
    }

    /**
     * Register one route file under the given prefix, middleware and controller namespace.
     *
     * @param string $prefix
     * @param array $middleware
     * @param string $namespace
     * @param string $routeFile
     * @return void
     */
    private function mapRouteFile(string $prefix, array $middleware, string $namespace, string $routeFile): void
    {
        Route::prefix($prefix)
            ->middleware($middleware)
            ->namespace($namespace)
            ->group(base_path($routeFile));
    }

    /**
     * List the prefix, middleware, controller namespace and file of every route file, in registration order.
     *
     * @return array
     */
    private function routeFiles(): array
    {
        $webWithPlayerActivity = ['web', 'update.player-activity'];

        return [
            ['', ['web'], $this->namespace, 'routes/web.php'],
            ['', ['web'], 'App\Admin\Controllers', 'routes/admin/web.php'],
            ['', ['web'], 'App\Admin\Controllers', 'routes/admin/monitoring/web.php'],
            ['', ['web'], 'App\Admin\GameMaps\Controllers', 'routes/admin/game-maps/web.php'],
            ['', ['web'], 'App\Admin\Locations\Controllers', 'routes/admin/locations/web.php'],
            ['', ['web'], 'App\Admin\Npcs\Controllers', 'routes/admin/npcs/web.php'],
            ['', ['web'], 'App\Admin\Items\Controllers', 'routes/admin/items/web.php'],
            ['', ['web'], 'App\Admin\Quests\Controllers', 'routes/admin/quests/web.php'],
            ['', ['web'], 'App\Admin\Classes\Controllers', 'routes/admin/classes/web.php'],
            ['', ['web'], 'App\Admin\Races\Controllers', 'routes/admin/races/web.php'],
            ['', ['web'], 'App\Admin\ClassMasteries\Controllers', 'routes/admin/class-masteries/web.php'],
            ['', ['web'], 'App\Admin\GemAbilities\Controllers', 'routes/admin/gem-abilities/web.php'],
            ['', ['web'], 'App\Admin\MapGems\Controllers', 'routes/admin/map-gems/web.php'],
            ['', ['web'], 'App\Admin\LocationGems\Controllers', 'routes/admin/location-gems/web.php'],
            ['', ['web'], 'App\Admin\Skills\Controllers', 'routes/admin/skills/web.php'],
            ['', ['web'], 'App\Admin\PassiveSkills\Controllers', 'routes/admin/passive-skills/web.php'],
            ['', ['web'], 'App\Admin\Kingdoms\Controllers', 'routes/admin/kingdoms/web.php'],
            ['', ['web'], 'App\Game\Quests\Controllers', 'routes/game/quests/web.php'],
            ['', ['web'], 'App\Game\GuideQuests\Controllers', 'routes/game/guide-quests/web.php'],
            ['', ['web'], 'App\Game\PassiveSkills\Controllers', 'routes/game/passive-skills/web.php'],
            ['', ['web'], 'App\Game\Core\Controllers', 'routes/game/web.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Gambler\Controllers', 'routes/game/gambler/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Events\Controllers', 'routes/game/events/api.php'],

            ['api', $webWithPlayerActivity, 'App\Admin\Controllers', 'routes/admin/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Controllers', 'routes/admin/monitoring/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\GameMaps\Controllers', 'routes/admin/game-maps/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Locations\Controllers', 'routes/admin/locations/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Npcs\Controllers', 'routes/admin/npcs/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Items\Controllers', 'routes/admin/items/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Quests\Controllers', 'routes/admin/quests/api.php'],
            ['', ['web'], 'App\Admin\Monsters\Controllers', 'routes/admin/monsters/web.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Monsters\Controllers', 'routes/admin/monsters/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Classes\Controllers', 'routes/admin/classes/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Races\Controllers', 'routes/admin/races/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\ClassMasteries\Controllers', 'routes/admin/class-masteries/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\GemAbilities\Controllers', 'routes/admin/gem-abilities/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\MapGems\Controllers', 'routes/admin/map-gems/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\LocationGems\Controllers', 'routes/admin/location-gems/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Skills\Controllers', 'routes/admin/skills/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\PassiveSkills\Controllers', 'routes/admin/passive-skills/api.php'],
            ['api', $webWithPlayerActivity, 'App\Admin\Kingdoms\Controllers', 'routes/admin/kingdoms/api.php'],
            ['api/information', $webWithPlayerActivity, 'App\Info\Controllers\Api', 'routes/information/api.php'],
            ['api/information/whos-playing', ['api', 'throttle:whos-playing'], 'App\Game\Info\WhosPlaying\Controllers\Api', 'routes/game/info/whos-playing/api.php'],
            ['', $webWithPlayerActivity, 'App\Game\Info\WhosPlaying\Controllers', 'routes/game/info/whos-playing/web.php'],

            ['api', $webWithPlayerActivity, 'App\Game\Gems\Controllers', 'routes/game/gems/api.php'],

            ['api', $webWithPlayerActivity, 'App\Game\Npcs\Actions\Seer\Controllers', 'routes/game/npc-actions/seer-actions/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Npcs\Actions\QueenOfHearts\Controllers', 'routes/game/npc-actions/queen-of-hearts/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Npcs\Actions\WorkBench\Controllers', 'routes/game/npc-actions/work-bench/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Npcs\Actions\LabyrinthOracle\Controllers', 'routes/game/npc-actions/labyrinth-oracle/api.php'],

            ['api', ['api', 'update.player-activity'], $this->namespace, 'routes/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Character\CharacterSheet\Controllers', 'routes/game/character/character-sheet/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Character\CharacterInventory\Controllers', 'routes/game/character/character-inventory/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Automation\Exploration\Controllers', 'routes/game/automation/exploration/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Automation\Delve\Controllers', 'routes/game/automation/delve/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Automation\FactionLoyalty\Controllers', 'routes/game/automation/faction-loyalty/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Automation\BatchCrafting\Controllers', 'routes/game/automation/batch-crafting/api.php'],
            ['api', ['web'], 'App\Game\Core\Controllers', 'routes/game/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Market\Controllers', 'routes/game/market-board/api.php'],
            ['api', ['web'], 'App\Game\Messages\Controllers', 'routes/game/messages/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Monsters\Controllers', 'routes/game/monsters/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Npcs\Controllers', 'routes/game/npcs/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Battle\Controllers', 'routes/game/battle/api.php'],
            ['api', ['web'], 'App\Game\Maps\Controllers', 'routes/game/maps/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Skills\Controllers', 'routes/game/skills/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Kingdoms\Controllers', 'routes/game/kingdoms/api.php'],
            ['api', ['web'], 'App\Game\PassiveSkills\Controllers', 'routes/game/passive-skills/api.php'],
            ['', $webWithPlayerActivity, 'App\Game\Quests\Controllers', 'routes/game/quests/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Shop\Controllers', 'routes/game/shop/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\GuideQuests\Controllers', 'routes/game/guide-quests/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\SpecialtyShops\Controllers', 'routes/game/specialty-shops/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Reincarnate\Controllers', 'routes/game/reincarnate/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\ClassRanks\Controllers', 'routes/game/class-ranks/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Factions\FactionLoyalty\Controllers', 'routes/game/factions/faction-loyalty/api.php'],
            ['api', $webWithPlayerActivity, 'App\Game\Tops\Controllers', 'routes/game/tops/api.php'],
        ];
    }
}
