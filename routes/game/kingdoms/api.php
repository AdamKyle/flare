<?php

Route::middleware(['auth'])->group(function () {
    Route::middleware(['throttle:100,1,kingdoms', 'is.character.who.they.say.they.are', 'is.character.dead', 'character.owns.kingdom', 'kingdom.automation.blocked'])->group(function () {

        Route::post('/kingdom/{kingdom}/rename', ['as' => 'kingdom.rename', 'uses' => 'Api\KingdomsController@rename']);

        Route::post('/kingdoms/abandon/{kingdom}', ['as' => 'abandon.kingdom', 'uses' => 'Api\KingdomsController@abandon']);

        Route::post('/kingdoms/purchase-people/{kingdom}', ['as' => 'kingdom.purchase.people', 'uses' => 'Api\KingdomsController@purchasePeople']);
    });
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.who.they.say.they.are', 'character.owns.kingdom'])->group(function () {
    Route::get('/player-kingdoms/{character}', ['as' => 'character.kingdoms', 'uses' => 'Api\KingdomInformationController@getKingdomsList']);
    Route::get('/player-kingdom/{character}/{kingdom}', ['as' => 'character.kingdom', 'uses' => 'Api\KingdomInformationController@fetchKingdomDetails']);
    Route::get('/kingdoms/{character}/{kingdom}', ['as' => 'kingdoms.location', 'uses' => 'Api\KingdomInformationController@getLocationData']);
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.who.they.say.they.are'])->group(function () {
    Route::get('/kingdom/{kingdom}/{character}', ['as' => 'kingdom.character.info', 'uses' => 'Api\KingdomInformationController@getCharacterInfoForKingdom']);
});

Route::middleware(['auth', 'throttle:25,1,kingdom-logs', 'is.character.who.they.say.they.are'])->group(function () {
    Route::post('/kingdom/opened-log/{character}/{kingdomLog}', ['as' => 'kingdoms.update-log', 'uses' => 'Api\KingdomInformationController@updateLog']);
    Route::post('/kingdom/delete-log/{character}/{kingdomLog}', ['as' => 'game.kingdom.delete-log', 'uses' => 'Api\KingdomInformationController@deleteLog']);
    Route::post('/kingdom/batch-delete-logs/{character}', ['as' => 'game.kingdom.batch-delete-logs', 'uses' => 'Api\KingdomInformationController@batchDeleteLogs']);
    Route::post('/kingdom/delete-all-logs/{character}', ['as' => 'kingdoms.delete-all-logs', 'uses' => 'Api\KingdomInformationController@deleteAllLogs']);
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.dead', 'is.character.who.they.say.they.are', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/{character}/settle', ['as' => 'kingdoms.settle', 'uses' => 'Api\KingdomSettleController@settle']);
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.dead', 'is.character.who.they.say.they.are', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/{character}/purchase-npc-kingdom', ['as' => 'kingdoms.purchase.npc.kingdom', 'uses' => 'Api\NpcKingdomController@purchase']);
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.dead', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/{character}/upgrade-building/{building}', ['as' => 'kingdoms.building.upgrade', 'uses' => 'Api\KingdomBuildingsController@upgradeKingdomBuilding']);
    Route::post('/kingdoms/building-upgrade/cancel', ['as' => 'kingdoms.building.queue.delete', 'uses' => 'Api\KingdomBuildingsController@removeKingdomBuildingFromQueue']);
    Route::post('/kingdoms/{character}/rebuild-building/{building}', ['as' => 'kingdoms.building.rebuild', 'uses' => 'Api\KingdomBuildingsController@rebuildKingdomBuilding']);
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.dead', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/{kingdom}/recruit-units/{gameUnit}', ['as' => 'kingdoms.recruit.units', 'uses' => 'Api\KingdomUnitsController@recruitUnits']);
    Route::post('/kingdoms/recruit-units/cancel', ['as' => 'kingdoms.recruit.units.cancel', 'uses' => 'Api\KingdomUnitsController@cancelRecruit']);
});

Route::middleware(['auth', 'throttle:25,1,kingdom-treasury', 'is.character.dead', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/embezzle/{kingdom}', ['as' => 'kingdom.embezzle', 'uses' => 'Api\KingdomTreasuryController@embezzle']);
    Route::post('/kingdoms/mass-embezzle/{character}', ['as' => 'kingdom.mass.embezzle', 'uses' => 'Api\KingdomTreasuryController@massEmbezzle']);
    Route::post('/kingdoms/deposit/{kingdom}', ['as' => 'kingdom.deposit', 'uses' => 'Api\KingdomTreasuryController@deposit']);
});

Route::middleware(['auth', 'throttle:25,1,kingdom-gold-bars', 'is.character.dead', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/purchase-gold-bars/{kingdom}', ['as' => 'kingdom.purchase.bars', 'uses' => 'Api\KingdomGoldBarsController@purchaseGoldBars']);
    Route::post('/kingdoms/withdraw-bars-as-gold/{kingdom}', ['as' => 'kingdom.withdraw.bars', 'uses' => 'Api\KingdomGoldBarsController@withdrawGoldBars']);
});

Route::middleware(['auth', 'throttle:25,1,kingdom-steel', 'is.character.dead', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'kingdom.automation.blocked'])->group(function () {
    Route::post('/kingdoms/smelt-iron/{kingdom}', ['as' => 'kingdom.smelt.iron', 'uses' => 'Api\KingdomSteelController@smeltSteel']);
    Route::post('/kingdoms/cancel-smelting/{kingdom}', ['as' => 'kingdom.cancel.smelting', 'uses' => 'Api\KingdomSteelController@cancelSmelting']);
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.dead', 'is.character.who.they.say.they.are', 'character.owns.kingdom'])->group(function () {
    Route::get('/kingdoms/units/{character}/{kingdom}/call-reinforcements', ['as' => 'kingdom.fetch.units', 'uses' => 'Api\UnitMovementController@fetchAvailableKingdomsAndUnits']);
    Route::post('/kingdom/move-reinforcements/{character}/{kingdom}', ['as' => 'kingdom.call.reinforcements', 'uses' => 'Api\UnitMovementController@moveUnitsBetweenOwnKingdom'])->middleware('kingdom.automation.blocked');
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.dead', 'is.character.who.they.say.they.are'])->group(function () {
    Route::get('/fetch-attacking-data/{kingdom}/{character}', ['as' => 'kingdom.fetch.attacking-data', 'uses' => 'Api\AttackKingdom@fetchAttackingData']);

    Route::post('/drop-items-on-kingdom/{kingdom}/{character}', ['as' => 'drop.items.on.kingdoms', 'uses' => 'Api\AttackKingdom@dropItems'])->middleware('kingdom.automation.blocked');
    Route::post('/attack-kingdom-with-units/{kingdom}/{character}', ['as' => 'attack.kingdom', 'uses' => 'Api\AttackKingdom@attackWithUnits'])->middleware('kingdom.automation.blocked');
    Route::post('/recall-units/{unitMovementQueue}/{character}', ['as' => 'recall.units', 'uses' => 'Api\UnitMovementController@recallUnits'])->middleware('kingdom.automation.blocked');
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.who.they.say.they.are'])->group(function () {
    Route::middleware(['character.owns.kingdom'])->group(function () {
        Route::get('/kingdom/building-expansion/details/{kingdomBuilding}/{character}', ['as' => 'kingdom.fetch.building-expansion', 'uses' => 'Api\ResourceBuildingExpansionController@getBuildingExpansionDetails']);
    });

    Route::middleware(['character.owns.kingdom', 'is.character.dead', 'kingdom.automation.blocked'])->group(function () {
        Route::post('/kingdom/building-expansion/expand/{kingdomBuilding}/{character}', ['as' => 'kingdom.expand.building-expansion', 'uses' => 'Api\ResourceBuildingExpansionController@expandBuilding']);
        Route::post('/kingdom/building-expansion/cancel-expand/{kingdomBuilding}/{character}', ['as' => 'kingdom.cancel-expansion.building-expansion', 'uses' => 'Api\ResourceBuildingExpansionController@cancelExpansionBuilding']);
    });
});

Route::middleware(['auth', 'throttle:100,1,kingdoms', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'is.character.dead'])->group(function () {
    Route::get('/kingdoms/{kingdom}/{character}/resource-transfer-request', ['as' => 'kingdom.resource-transfer-request', 'uses' => 'Api\ResourceTransferController@getKingdomsForResourceTransferRequest']);
    Route::post('/kingdom/{character}/send-request-for-resources', ['as' => 'kingdom.send-request-for-resources', 'uses' => 'Api\ResourceTransferController@transferResources'])->middleware('kingdom.automation.blocked');
});

Route::middleware([
    'auth', 'throttle:100,1,kingdoms', 'is.character.who.they.say.they.are', 'character.owns.kingdom',
])->group(function () {
    Route::get('/kingdom/queues/{kingdom}/{character}', ['as' => 'kingdom.queues', 'uses' => 'Api\KingdomQueueController@fetchQueuesForKingdom']);
    Route::get('/kingdom/capital-city/manage-buildings/{character}/{kingdom}', ['as' => 'kingdom.capital-city.manage.buildings', 'uses' => 'Api\CapitalCityManagementController@fetchKingdomsWithUpgradableBuildingType']);
    Route::get('/kingdom/capital-city/manage-units/{character}/{kingdom}', ['as' => 'kingdom.capital-city.manage.units', 'uses' => 'Api\CapitalCityManagementController@fetchKingdomsWithRecruitableUnitType']);
    Route::get('/kingdom/capital-city/building-queues/{character}/{kingdom}', ['as' => 'kingdom.capital-city.building-queues.units', 'uses' => 'Api\CapitalCityManagementController@fetchKingdomBuildingManagementQueues']);
    Route::get('/kingdom/capital-city/unit-queues/{character}/{kingdom}', ['as' => 'kingdom.capital-city.unit-queues.units', 'uses' => 'Api\CapitalCityManagementController@fetchKingdomUnitManagementQueues']);
    Route::get('/kingdom/capital-city/{character}/{kingdom}/gold-bar-details', ['as' => 'kingdom.capital-city.gold-bar-management', 'uses' => 'Api\CapitalCityManagementController@fetchGoldBarData']);
    Route::post('/kingdom/make-capital-city/{kingdom}/{character}', ['as' => 'kingdom.make.capital-city', 'uses' => 'Api\CapitalCityManagementController@makeCapitalCity'])->middleware('kingdom.automation.blocked');
    Route::post('/kingdom/capital-city/walk-all-cities/{character}/{kingdom}', ['as' => 'capital.city.walk-kingdoms', 'uses' => 'Api\CapitalCityManagementController@walkAllKingdoms'])->middleware('kingdom.automation.blocked');
    Route::post('/kingdom/capital-city/upgrade-building-requests/{character}/{kingdom}', ['as' => 'capital.city.building-upgrade-request', 'uses' => 'Api\CapitalCityManagementController@upgradeBuildings'])->middleware('kingdom.automation.blocked');
    Route::post('/kingdom/capital-city/recruit-unit-requests/{character}/{kingdom}', ['as' => 'capital.city.recruit-unit-request', 'uses' => 'Api\CapitalCityManagementController@recruitUnits'])->middleware('kingdom.automation.blocked');
    Route::post('/kingdom/capital-city/cancel-building-request/{character}/{kingdom}', ['as' => 'capital.city-cancel-building-request', 'uses' => 'Api\CapitalCityManagementController@cancelBuildingOrdersOrders'])->middleware('kingdom.automation.blocked');
    Route::post('/kingdom/capital-city/cancel-unit-request/{character}/{kingdom}', ['as' => 'capital.city-cancel-unit-request', 'uses' => 'Api\CapitalCityManagementController@cancelUnitRecruitOrders'])->middleware('kingdom.automation.blocked');
});

Route::middleware([
    'auth', 'throttle:25,1,kingdom-capital-gold-bars', 'is.character.who.they.say.they.are', 'character.owns.kingdom', 'kingdom.automation.blocked',
])->group(function () {
    Route::post('/kingdom/capital-city/deposit-gold-bars/{character}/{kingdom}', ['as' => 'capital.city.deposit.gold.bars', 'uses' => 'Api\CapitalCityManagementController@depositGoldBars']);
    Route::post('/kingdom/capital-city/withdraw-gold-bars/{character}/{kingdom}', ['as' => 'capital.city.withdraw.gold.bars', 'uses' => 'Api\CapitalCityManagementController@withDrawGoldBars']);
});
