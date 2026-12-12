<?php

namespace App\Game\Info\WhosPlaying\Providers;

use App\Game\Info\WhosPlaying\Contracts\OnlineCharacterIdsQuery;
use App\Game\Info\WhosPlaying\Contracts\OnlineCharactersQuery;
use App\Game\Info\WhosPlaying\Contracts\OnlineMapPlayersQuery;
use App\Game\Info\WhosPlaying\Services\OnlineCharactersService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Bind the online character ids, online characters and online map players queries to the online characters service.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->bind(OnlineCharacterIdsQuery::class, OnlineCharactersService::class);
        $this->app->bind(OnlineCharactersQuery::class, OnlineCharactersService::class);
        $this->app->bind(OnlineMapPlayersQuery::class, OnlineCharactersService::class);
    }

    /**
     * Limit the public Who's Playing api to sixty requests a minute for each visitor.
     *
     * @return void
     */
    public function boot(): void
    {
        RateLimiter::for('whos-playing', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
