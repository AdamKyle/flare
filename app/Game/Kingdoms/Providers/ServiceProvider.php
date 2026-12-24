<?php

namespace App\Game\Kingdoms\Providers;

use App\Game\Kingdoms\Console\Commands\DeleteKingdomLogs;
use App\Game\Kingdoms\Console\Commands\RepairKingdomData;
use App\Game\Kingdoms\Console\Commands\ResetCapitalCityWalkingStatus;
use App\Game\Kingdoms\Console\Commands\UpdateKingdoms;
use App\Game\Kingdoms\Contracts\CharacterGoldBarDeposit;
use App\Game\Kingdoms\Middleware\BlocksKingdomAutomationManagement;
use App\Game\Kingdoms\Middleware\DoesKingdomBelongToAuthorizedUser;
use App\Game\Kingdoms\Service\CharacterGoldBarDepositService;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the Kingdoms module contracts and commands.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->bind(CharacterGoldBarDeposit::class, CharacterGoldBarDepositService::class);

        $this->commands([
            DeleteKingdomLogs::class,
            RepairKingdomData::class,
            UpdateKingdoms::class,
            ResetCapitalCityWalkingStatus::class,
        ]);
    }

    /**
     * Register the Kingdoms module middleware aliases.
     *
     * @return void
     */
    public function boot(): void
    {
        $router = $this->app['router'];

        $router->aliasMiddleware('character.owns.kingdom', DoesKingdomBelongToAuthorizedUser::class);
        $router->aliasMiddleware('kingdom.automation.blocked', BlocksKingdomAutomationManagement::class);
    }
}
