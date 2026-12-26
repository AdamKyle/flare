<?php

namespace App\Game\Skills\Providers;

use App\Game\Skills\Console\Commands\AssignNewSkillsToPlayers;
use App\Game\Skills\Contracts\SkillBonusQuery;
use App\Game\Skills\Services\SkillBonusService;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the Skills module's contract binding and console commands.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->bind(SkillBonusQuery::class, SkillBonusService::class);

        $this->commands([
            AssignNewSkillsToPlayers::class,
        ]);
    }
}
