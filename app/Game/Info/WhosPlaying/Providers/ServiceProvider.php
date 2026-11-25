<?php

namespace App\Game\Info\WhosPlaying\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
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
