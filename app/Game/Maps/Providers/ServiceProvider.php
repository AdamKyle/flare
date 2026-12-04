<?php

namespace App\Game\Maps\Providers;

use App\Game\Maps\Contracts\CoordinatesQuery;
use App\Game\Maps\Services\CoordinatesQueryService;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Bind the coordinates query contract to its cache-backed service.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->bind(CoordinatesQuery::class, CoordinatesQueryService::class);
    }
}
