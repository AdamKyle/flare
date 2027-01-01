<?php

namespace App\Game\Character\Providers;

use App\Game\Character\Console\Commands\AssignNewFactionsToCharacters;
use App\Game\Character\Console\Commands\CreateCharacterAttackDataCache;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the Character module's console commands.
     *
     * @return void
     */
    public function register(): void
    {
        $this->commands([
            CreateCharacterAttackDataCache::class,
            AssignNewFactionsToCharacters::class,
        ]);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot() {}
}
