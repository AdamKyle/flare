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
     * This namespace is applied to your controller routes.
     *
     * In addition, it is set as the URL generator's root namespace.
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
     * Register the application's custom rate limiters.
     *
     * @return void
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('chat', function (Request $request) {
            return Limit::perMinute(25)->by($request->ip());
        });

        RateLimiter::for('fighting', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip());
        });

        RateLimiter::for('crafting', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip());
        });

        RateLimiter::for('enchanting', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip());
        });

        RateLimiter::for('moving', function (Request $request) {
            return Limit::perMinute(100)->by($request->ip());
        });
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map(): void
    {
        $this->mapWebRoutes();
        $this->mapAdminRoutes();
        $this->mapAdminMonitoringWebRoutes();
        $this->mapAdminGameMapsWebRoutes();
        $this->mapAdminLocationsWebRoutes();
        $this->mapAdminNpcsWebRoutes();
        $this->mapAdminItemsWebRoutes();
        $this->mapAdminQuestsWebRoutes();
        $this->mapAdminClassesWebRoutes();
        $this->mapAdminRacesWebRoutes();
        $this->mapAdminClassMasteriesWebRoutes();
        $this->mapAdminGemAbilitiesWebRoutes();
        $this->mapAdminMapGemsWebRoutes();
        $this->mapAdminLocationGemsWebRoutes();
        $this->mapAdminSkillsWebRoutes();
        $this->mapAdminPassiveSkillsWebRoutes();
        $this->mapAdminKingdomsWebRoutes();
        $this->mapQuestRoutes();
        $this->mapGuideQuestsRoutes();
        $this->mapCharacterPassiveSkillsRoutes();
        $this->mapGameCoreRoutes();
        $this->mapGamblingRoutes();
        $this->mapEvents();

        $this->mapAdminApiRoutes();
        $this->mapAdminMonitoringApiRoutes();
        $this->mapAdminGameMapsApiRoutes();
        $this->mapAdminLocationsApiRoutes();
        $this->mapAdminNpcsApiRoutes();
        $this->mapAdminItemsApiRoutes();
        $this->mapAdminQuestsApiRoutes();
        $this->mapAdminMonstersWebRoutes();
        $this->mapAdminMonstersApiRoutes();
        $this->mapAdminClassesApiRoutes();
        $this->mapAdminRacesApiRoutes();
        $this->mapAdminClassMasteriesApiRoutes();
        $this->mapAdminGemAbilitiesApiRoutes();
        $this->mapAdminMapGemsApiRoutes();
        $this->mapAdminLocationGemsApiRoutes();
        $this->mapAdminSkillsApiRoutes();
        $this->mapAdminPassiveSkillsApiRoutes();
        $this->mapAdminKingdomsApiRoutes();
        $this->mapInformationApiRoutes();
        $this->mapWhosPlayingApiRoutes();
        $this->mapWhosPlayingWebRoutes();

        $this->mapGemRoutes();

        $this->mapSeerActions();
        $this->mapQueenOfHeartsActions();
        $this->mapWorkBenchActions();
        $this->mapLabyrinthOracleRoutes();

        $this->mapApiRoutes();
        $this->mapCharacterSheetRoutes();
        $this->mapCharacterInventoryRoutes();
        $this->mapExplorationAutomationApiRoutes();
        $this->mapDelveAutomationApiRoutes();
        $this->mapFactionLoyaltyAutomationApiRoutes();
        $this->mapBatchCraftingAutomationApiRoutes();
        $this->mapGameCoreApiRoutes();
        $this->mapGameMarketApiRoutes();
        $this->mapGameMessageApiRoutes();
        $this->mapMonstersApiRoutes();
        $this->mapGameNpcsApiRoutes();
        $this->mapGameBattleApiRoutes();
        $this->mapGameMapApiRoutes();
        $this->mapGameSkillsApiRoutes();
        $this->mapGameKingdomApiRoutes();
        $this->mapGamePassiveSkillApiRoutes();
        $this->mapQuestApiRoutes();
        $this->mapShopApiRoutes();
        $this->mapGameGuideQuestsApiRoutes();
        $this->mapSpecialtyShopApiRoutes();
        $this->mapReincarnateApiRoutes();
        $this->mapClassRanksApiRoutes();
        $this->mapFactionLoyaltyApiRoutes();
        $this->mapTopsApiRoutes();
    }

    /**
     * Define the "web" routes for the application.
     *
     * @return void
     */
    private function mapWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace($this->namespace)
            ->group(base_path('routes/web.php'));
    }

    /**
     * Define the Gems api routes.
     *
     * @return void
     */
    private function mapGemRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Gems\Controllers')
            ->group(base_path('routes/game/gems/api.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * @return void
     */
    private function mapApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['api', 'update.player-activity'])
            ->namespace($this->namespace)
            ->group(base_path('routes/api.php'));
    }

    /**
     * Define the Monsters api routes.
     *
     * @return void
     */
    private function mapMonstersApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Monsters\Controllers')
            ->group(base_path('routes/game/monsters/api.php'));
    }

    /**
     * Define the Game Npcs api routes.
     *
     * @return void
     */
    private function mapGameNpcsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Npcs\Controllers')
            ->group(base_path('routes/game/npcs/api.php'));
    }

    /**
     * Define the Character Sheet api routes.
     *
     * @return void
     */
    private function mapCharacterSheetRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Character\CharacterSheet\Controllers')
            ->group(base_path('routes/game/character/character-sheet/api.php'));
    }

    /**
     * Define the Character Inventory api routes.
     *
     * @return void
     */
    private function mapCharacterInventoryRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Character\CharacterInventory\Controllers')
            ->group(base_path('routes/game/character/character-inventory/api.php'));
    }

    /**
     * Define the Exploration automation api routes.
     *
     * @return void
     */
    private function mapExplorationAutomationApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Automation\Exploration\Controllers')
            ->group(base_path('routes/game/automation/exploration/api.php'));
    }

    /**
     * Define the Delve automation api routes.
     *
     * @return void
     */
    private function mapDelveAutomationApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Automation\Delve\Controllers')
            ->group(base_path('routes/game/automation/delve/api.php'));
    }

    /**
     * Define the Faction Loyalty automation api routes.
     *
     * @return void
     */
    private function mapFactionLoyaltyAutomationApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Automation\FactionLoyalty\Controllers')
            ->group(base_path('routes/game/automation/faction-loyalty/api.php'));
    }

    /**
     * Define the Batch Crafting automation api routes.
     *
     * @return void
     */
    private function mapBatchCraftingAutomationApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Automation\BatchCrafting\Controllers')
            ->group(base_path('routes/game/automation/batch-crafting/api.php'));
    }

    /**
     * Define the Kingdoms api routes.
     *
     * @return void
     */
    private function mapGameKingdomApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Kingdoms\Controllers')
            ->group(base_path('routes/game/kingdoms/api.php'));
    }

    /**
     * Define the Skills api routes.
     *
     * @return void
     */
    private function mapGameSkillsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Skills\Controllers')
            ->group(base_path('routes/game/skills/api.php'));
    }

    /**
     * Define the Shop api routes.
     *
     * @return void
     */
    private function mapShopApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Shop\Controllers')
            ->group(base_path('routes/game/shop/api.php'));
    }

    /**
     * Define the Admin web routes.
     *
     * @return void
     */
    private function mapAdminRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Controllers')
            ->group(base_path('routes/admin/web.php'));
    }

    /**
     * Define the Admin api routes.
     *
     * @return void
     */
    private function mapAdminApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Controllers')
            ->group(base_path('routes/admin/api.php'));
    }

    /**
     * Define the Admin Monitoring web routes.
     *
     * @return void
     */
    private function mapAdminMonitoringWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Controllers')
            ->group(base_path('routes/admin/monitoring/web.php'));
    }

    /**
     * Define the Admin Monitoring api routes.
     *
     * @return void
     */
    private function mapAdminMonitoringApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Controllers')
            ->group(base_path('routes/admin/monitoring/api.php'));
    }

    /**
     * Define the Admin Game Maps web routes.
     *
     * @return void
     */
    private function mapAdminGameMapsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\GameMaps\Controllers')
            ->group(base_path('routes/admin/game-maps/web.php'));
    }

    /**
     * Define the Admin Game Maps api routes.
     *
     * @return void
     */
    private function mapAdminGameMapsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\GameMaps\Controllers')
            ->group(base_path('routes/admin/game-maps/api.php'));
    }

    /**
     * Define the Admin Locations web routes.
     *
     * @return void
     */
    private function mapAdminLocationsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Locations\Controllers')
            ->group(base_path('routes/admin/locations/web.php'));
    }

    /**
     * Define the Admin Locations api routes.
     *
     * @return void
     */
    private function mapAdminLocationsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Locations\Controllers')
            ->group(base_path('routes/admin/locations/api.php'));
    }

    /**
     * Define the Admin Npcs web routes.
     *
     * @return void
     */
    private function mapAdminNpcsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Npcs\Controllers')
            ->group(base_path('routes/admin/npcs/web.php'));
    }

    /**
     * Define the Admin Npcs api routes.
     *
     * @return void
     */
    private function mapAdminNpcsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Npcs\Controllers')
            ->group(base_path('routes/admin/npcs/api.php'));
    }

    /**
     * Define the Admin Items web routes.
     *
     * @return void
     */
    private function mapAdminItemsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Items\Controllers')
            ->group(base_path('routes/admin/items/web.php'));
    }

    /**
     * Define the Admin Items api routes.
     *
     * @return void
     */
    private function mapAdminItemsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Items\Controllers')
            ->group(base_path('routes/admin/items/api.php'));
    }

    /**
     * Define the Admin Quests web routes.
     *
     * @return void
     */
    private function mapAdminQuestsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Quests\Controllers')
            ->group(base_path('routes/admin/quests/web.php'));
    }

    /**
     * Define the Admin Quests api routes.
     *
     * @return void
     */
    private function mapAdminQuestsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Quests\Controllers')
            ->group(base_path('routes/admin/quests/api.php'));
    }

    /**
     * Define the Admin Monsters web routes.
     *
     * @return void
     */
    private function mapAdminMonstersWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Monsters\Controllers')
            ->group(base_path('routes/admin/monsters/web.php'));
    }

    /**
     * Define the Admin Monsters api routes.
     *
     * @return void
     */
    private function mapAdminMonstersApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Monsters\Controllers')
            ->group(base_path('routes/admin/monsters/api.php'));
    }

    /**
     * Define the Admin Classes web routes.
     *
     * @return void
     */
    private function mapAdminClassesWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Classes\Controllers')
            ->group(base_path('routes/admin/classes/web.php'));
    }

    /**
     * Define the Admin Classes api routes.
     *
     * @return void
     */
    private function mapAdminClassesApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Classes\Controllers')
            ->group(base_path('routes/admin/classes/api.php'));
    }

    /**
     * Define the Admin Races web routes.
     *
     * @return void
     */
    private function mapAdminRacesWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Races\Controllers')
            ->group(base_path('routes/admin/races/web.php'));
    }

    /**
     * Define the Admin Races api routes.
     *
     * @return void
     */
    private function mapAdminRacesApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Races\Controllers')
            ->group(base_path('routes/admin/races/api.php'));
    }

    /**
     * Define the Admin Class Masteries web routes.
     *
     * @return void
     */
    private function mapAdminClassMasteriesWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\ClassMasteries\Controllers')
            ->group(base_path('routes/admin/class-masteries/web.php'));
    }

    /**
     * Define the Admin Class Masteries api routes.
     *
     * @return void
     */
    private function mapAdminClassMasteriesApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\ClassMasteries\Controllers')
            ->group(base_path('routes/admin/class-masteries/api.php'));
    }

    /**
     * Define the Admin Gem Abilities web routes.
     *
     * @return void
     */
    private function mapAdminGemAbilitiesWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\GemAbilities\Controllers')
            ->group(base_path('routes/admin/gem-abilities/web.php'));
    }

    /**
     * Define the Admin Gem Abilities api routes.
     *
     * @return void
     */
    private function mapAdminGemAbilitiesApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\GemAbilities\Controllers')
            ->group(base_path('routes/admin/gem-abilities/api.php'));
    }

    /**
     * Define the Admin Map Gems web routes.
     *
     * @return void
     */
    private function mapAdminMapGemsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\MapGems\Controllers')
            ->group(base_path('routes/admin/map-gems/web.php'));
    }

    /**
     * Define the Admin Map Gems api routes.
     *
     * @return void
     */
    private function mapAdminMapGemsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\MapGems\Controllers')
            ->group(base_path('routes/admin/map-gems/api.php'));
    }

    /**
     * Define the Admin Location Gems web routes.
     *
     * @return void
     */
    private function mapAdminLocationGemsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\LocationGems\Controllers')
            ->group(base_path('routes/admin/location-gems/web.php'));
    }

    /**
     * Define the Admin Location Gems api routes.
     *
     * @return void
     */
    private function mapAdminLocationGemsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\LocationGems\Controllers')
            ->group(base_path('routes/admin/location-gems/api.php'));
    }

    /**
     * Define the Admin Skills web routes.
     *
     * @return void
     */
    private function mapAdminSkillsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Skills\Controllers')
            ->group(base_path('routes/admin/skills/web.php'));
    }

    /**
     * Define the Admin Skills api routes.
     *
     * @return void
     */
    private function mapAdminSkillsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Skills\Controllers')
            ->group(base_path('routes/admin/skills/api.php'));
    }

    /**
     * Define the Admin Passive Skills web routes.
     *
     * @return void
     */
    private function mapAdminPassiveSkillsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\PassiveSkills\Controllers')
            ->group(base_path('routes/admin/passive-skills/web.php'));
    }

    /**
     * Define the Admin Passive Skills api routes.
     *
     * @return void
     */
    private function mapAdminPassiveSkillsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\PassiveSkills\Controllers')
            ->group(base_path('routes/admin/passive-skills/api.php'));
    }

    /**
     * Define the Admin Kingdom Buildings, Units, and workbook web routes.
     *
     * @return void
     */
    private function mapAdminKingdomsWebRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Admin\Kingdoms\Controllers')
            ->group(base_path('routes/admin/kingdoms/web.php'));
    }

    /**
     * Define the Admin Kingdom Buildings, Units, and workbook api routes.
     *
     * @return void
     */
    private function mapAdminKingdomsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Admin\Kingdoms\Controllers')
            ->group(base_path('routes/admin/kingdoms/api.php'));
    }

    /**
     * Define the public Information api routes.
     *
     * @return void
     */
    private function mapInformationApiRoutes(): void
    {
        Route::prefix('api/information')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Info\Controllers\Api')
            ->group(base_path('routes/information/api.php'));
    }

    /**
     * Define the public, rate limited Who's Playing api routes.
     *
     * @return void
     */
    private function mapWhosPlayingApiRoutes(): void
    {
        Route::prefix('api/information/whos-playing')
            ->middleware(['api', 'throttle:whos-playing'])
            ->namespace('App\Game\Info\WhosPlaying\Controllers\Api')
            ->group(base_path('routes/game/info/whos-playing/api.php'));
    }

    /**
     * Define the public Who's Playing web routes.
     *
     * @return void
     */
    private function mapWhosPlayingWebRoutes(): void
    {
        Route::middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Info\WhosPlaying\Controllers')
            ->group(base_path('routes/game/info/whos-playing/web.php'));
    }

    /**
     * Define the Game Core web routes.
     *
     * @return void
     */
    private function mapGameCoreRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Game\Core\Controllers')
            ->group(base_path('routes/game/web.php'));
    }

    /**
     * Define the Quests web routes.
     *
     * @return void
     */
    private function mapQuestRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Game\Quests\Controllers')
            ->group(base_path('routes/game/quests/web.php'));
    }

    /**
     * Define the Guide Quests web routes.
     *
     * @return void
     */
    private function mapGuideQuestsRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Game\GuideQuests\Controllers')
            ->group(base_path('routes/game/guide-quests/web.php'));
    }

    /**
     * Define the Character Passive Skills web routes.
     *
     * @return void
     */
    private function mapCharacterPassiveSkillsRoutes(): void
    {
        Route::middleware('web')
            ->namespace('App\Game\PassiveSkills\Controllers')
            ->group(base_path('routes/game/passive-skills/web.php'));
    }

    /**
     * Define the Gambler api routes.
     *
     * @return void
     */
    private function mapGamblingRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Gambler\Controllers')
            ->group(base_path('routes/game/gambler/api.php'));
    }

    /**
     * Define the Game Core api routes.
     *
     * @return void
     */
    private function mapGameCoreApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web'])
            ->namespace('App\Game\Core\Controllers')
            ->group(base_path('routes/game/api.php'));
    }

    /**
     * Define the Messages api routes.
     *
     * @return void
     */
    private function mapGameMessageApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware('web')
            ->namespace('App\Game\Messages\Controllers')
            ->group(base_path('routes/game/messages/api.php'));
    }

    /**
     * Define the Battle api routes.
     *
     * @return void
     */
    private function mapGameBattleApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Battle\Controllers')
            ->group(base_path('routes/game/battle/api.php'));
    }

    /**
     * Define the Maps api routes.
     *
     * @return void
     */
    private function mapGameMapApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware('web')
            ->namespace('App\Game\Maps\Controllers')
            ->group(base_path('routes/game/maps/api.php'));
    }

    /**
     * Define the Market api routes.
     *
     * @return void
     */
    private function mapGameMarketApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Market\Controllers')
            ->group(base_path('routes/game/market-board/api.php'));
    }

    /**
     * Define the Quests api routes.
     *
     * @return void
     */
    private function mapQuestApiRoutes(): void
    {
        Route::middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Quests\Controllers')
            ->group(base_path('routes/game/quests/api.php'));
    }

    /**
     * Define the Passive Skills api routes.
     *
     * @return void
     */
    private function mapGamePassiveSkillApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware('web')
            ->namespace('App\Game\PassiveSkills\Controllers')
            ->group(base_path('routes/game/passive-skills/api.php'));
    }

    /**
     * Define the Guide Quests api routes.
     *
     * @return void
     */
    private function mapGameGuideQuestsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\GuideQuests\Controllers')
            ->group(base_path('routes/game/guide-quests/api.php'));
    }

    /**
     * Define the Specialty Shops api routes.
     *
     * @return void
     */
    private function mapSpecialtyShopApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\SpecialtyShops\Controllers')
            ->group(base_path('routes/game/specialty-shops/api.php'));
    }

    /**
     * Define the Reincarnate api routes.
     *
     * @return void
     */
    private function mapReincarnateApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Reincarnate\Controllers')
            ->group(base_path('routes/game/reincarnate/api.php'));
    }

    /**
     * Define the Class Ranks api routes.
     *
     * @return void
     */
    private function mapClassRanksApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\ClassRanks\Controllers')
            ->group(base_path('routes/game/class-ranks/api.php'));
    }

    /**
     * Define the Seer npc action api routes.
     *
     * @return void
     */
    private function mapSeerActions(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Npcs\Actions\Seer\Controllers')
            ->group(base_path('routes/game/npc-actions/seer-actions/api.php'));
    }

    /**
     * Define the Queen of Hearts npc action api routes.
     *
     * @return void
     */
    private function mapQueenOfHeartsActions(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Npcs\Actions\QueenOfHearts\Controllers')
            ->group(base_path('routes/game/npc-actions/queen-of-hearts/api.php'));
    }

    /**
     * Define the Labyrinth Oracle npc action api routes.
     *
     * @return void
     */
    private function mapLabyrinthOracleRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Npcs\Actions\LabyrinthOracle\Controllers')
            ->group(base_path('routes/game/npc-actions/labyrinth-oracle/api.php'));
    }

    /**
     * Define the Work Bench npc action api routes.
     *
     * @return void
     */
    private function mapWorkBenchActions(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Npcs\Actions\WorkBench\Controllers')
            ->group(base_path('routes/game/npc-actions/work-bench/api.php'));
    }

    /**
     * Define the Events api routes.
     *
     * @return void
     */
    private function mapEvents(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Events\Controllers')
            ->group(base_path('routes/game/events/api.php'));
    }

    /**
     * Define the Faction Loyalty api routes.
     *
     * @return void
     */
    private function mapFactionLoyaltyApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Factions\FactionLoyalty\Controllers')
            ->group(base_path('routes/game/factions/faction-loyalty/api.php'));
    }

    /**
     * Define the Tops api routes.
     *
     * @return void
     */
    private function mapTopsApiRoutes(): void
    {
        Route::prefix('api')
            ->middleware(['web', 'update.player-activity'])
            ->namespace('App\Game\Tops\Controllers')
            ->group(base_path('routes/game/tops/api.php'));
    }
}
