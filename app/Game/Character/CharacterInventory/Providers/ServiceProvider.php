<?php

namespace App\Game\Character\CharacterInventory\Providers;

use App\Game\Character\CharacterInventory\Contracts\CurrencyCacheIssuer;
use App\Game\Character\CharacterInventory\Contracts\EquippedSlotQuery;
use App\Game\Character\CharacterInventory\Services\CharacterInventoryComparisonService;
use App\Game\Character\CharacterInventory\Services\CurrencyCacheGenerator;
use Illuminate\Support\ServiceProvider as ApplicationServiceProvider;

class ServiceProvider extends ApplicationServiceProvider
{
    /**
     * Register the Character Inventory module public contracts.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->bind(CurrencyCacheIssuer::class, function () {
            return new CurrencyCacheGenerator;
        });

        $this->app->bind(EquippedSlotQuery::class, CharacterInventoryComparisonService::class);
    }

    /**
     * Boot the Character Inventory module, which currently needs no boot-time setup.
     *
     * @return void
     */
    public function boot(): void {}
}
