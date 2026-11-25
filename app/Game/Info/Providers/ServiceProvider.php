<?php

namespace App\Game\Info\Providers;

use App\Game\Info\WhosPlaying\Providers\ServiceProvider as WhosPlayingServiceProvider;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the Info sub-module providers.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->register(WhosPlayingServiceProvider::class);
    }
}
