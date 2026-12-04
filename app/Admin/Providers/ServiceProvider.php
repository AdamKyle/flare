<?php

namespace App\Admin\Providers;

use App\Admin\Console\Commands\CreateAdminAccount;
use App\Admin\Console\Commands\GenerateGemMaps;
use App\Admin\Console\Commands\GiveKingdomsToNpcs;
use App\Admin\Middleware\IsAdminMiddleware;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the admin console commands.
     *
     * @return void
     */
    public function register(): void
    {
        $this->commands([CreateAdminAccount::class, GenerateGemMaps::class, GiveKingdomsToNpcs::class]);
    }

    /**
     * Register the admin middleware alias.
     *
     * @param Router $router
     * @return void
     */
    public function boot(Router $router): void
    {
        $router->aliasMiddleware('is.admin', IsAdminMiddleware::class);
    }
}
