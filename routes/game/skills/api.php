<?php

Route::middleware(['auth', 'throttle:100,1,skills', 'is.player.banned', 'is.character.who.they.say.they.are'])->group(function () {

    Route::get('/character/skills/{character}', ['uses' => 'Api\SkillsController@fetchSkills']);
    Route::get('/character/skill/{character}/{skill}', ['uses' => 'Api\SkillsController@skillInformation']);

    Route::middleware(['is.character.dead'])->group(function () {
        // Fetch Items
        Route::get('/crafting/{character}', ['uses' => 'Api\CraftingController@fetchItemsToCraft']);

        // Fetch Craftable Weapons for class
        Route::get('/craft-for-class/{character}', ['uses' => 'Api\CraftingController@fetchItemsForClass']);

        // Fetch Item Affixes
        Route::get('/enchanting/{character}', ['uses' => 'Api\EnchantingController@fetchAffixes']);

        // Fetch Paginated Enchanting Items
        Route::get('/enchanting/{character}/items', ['uses' => 'Api\EnchantingController@items']);

        // Fetch Paginated Enchanting Affixes
        Route::get('/enchanting/{character}/affixes', ['uses' => 'Api\EnchantingController@affixes']);

        // Fetch Alchemy Items
        Route::get('/alchemy/{character}', ['uses' => 'Api\AlchemyController@alchemyItems']);

        // Fetch Paginated Alchemy Items
        Route::get('/alchemy/{character}/items', ['uses' => 'Api\AlchemyController@items']);

        // Fetch Trinkets
        Route::get('/trinket-crafting/{character}', ['uses' => 'Api\TrinketCraftingController@fetchItemsToCraft']);

        // Fetch Paginated Trinkets
        Route::get('/trinket-crafting/{character}/items', ['uses' => 'Api\TrinketCraftingController@items']);

        // Fetch Gem Tiers
        Route::get('/gem-crafting/craftable-tiers/{character}', ['uses' => 'Api\GemCraftingController@getCraftableItems']);

        // Train Item Skills
        Route::post('/item-skills/train/{character}/{itemId}/{itemSkillProgressionId}', ['uses' => 'Api\ItemSkillController@trainSkill']);

        // Stop Training Skills
        Route::post('/item-skills/stop-training/{character}/{itemId}/{itemSkillProgressionId}', ['uses' => 'Api\ItemSkillController@stopTrainingSkill']);

        // Handle Training a specific skill.
        Route::post('/skill/train/{character}', ['uses' => 'Api\SkillsController@train']);

        // Handle Canceling the train of that skill.
        Route::post('/skill/cancel-train/{character}/{skill}', ['uses' => 'Api\SkillsController@cancelTrain']);

        Route::group(['middleware' => 'throttle:crafting'], function () {
            // Craft Item
            Route::post('/craft/{character}', ['uses' => 'Api\CraftingController@craft']);
        });

        Route::group(['middleware' => 'throttle:crafting'], function () {
            // Craft Gem
            Route::post('/gem-crafting/craft/{character}', ['uses' => 'Api\GemCraftingController@craftGem']);
        });

        Route::group(['middleware' => 'throttle:enchanting'], function () {
            // Enchant Item
            Route::post('/enchant/{character}', ['uses' => 'Api\EnchantingController@enchant']);
        });

        Route::group(['middleware' => 'throttle:25,1,disenchanting'], function () {
            // Disenchant Item
            Route::post('/disenchant/{item}', ['uses' => 'Api\DisenchantingController@disenchant']);
        });

        Route::group(['middleware' => 'throttle:25,1,alchemy'], function () {
            // Alchemy
            Route::post('/transmute/{character}', ['uses' => 'Api\AlchemyController@transmute']);
        });

        Route::group(['middleware' => 'throttle:25,1,trinket-crafting'], function () {
            // Trinket Crafting
            Route::post('/trinket-craft/{character}', ['uses' => 'Api\TrinketCraftingController@craftTrinket']);
        });
    });
});
