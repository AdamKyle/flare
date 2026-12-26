<?php

namespace App\Game\BattleRewardProcessing\Providers;

use App\Game\BattleRewardProcessing\Services\BattleRewardMessageContext;
use App\Game\BattleRewardProcessing\Services\CharacterCurrencyRewardService;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the battle reward services that keep one instance per request.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton(CharacterCurrencyRewardService::class);

        $this->app->singleton(BattleRewardMessageContext::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void {}
}
