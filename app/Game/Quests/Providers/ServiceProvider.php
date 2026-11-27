<?php

namespace App\Game\Quests\Providers;

use App\Game\Quests\Console\Commands\CreateQuestCache;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the quest module's console commands.
     *
     * @return void
     */
    public function register(): void
    {
        $this->commands([
            CreateQuestCache::class,
        ]);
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
