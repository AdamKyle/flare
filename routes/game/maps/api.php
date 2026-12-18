<?php

Route::middleware(['auth', 'throttle:100,1,maps', 'is.player.banned', 'is.character.who.they.say.they.are'])->group(function () {

    Route::get('/map/traverse-maps', ['uses' => 'Api\MapController@traverseMaps']);

    // Map related info:
    Route::get('/map/{character}', ['uses' => 'Api\MapController@mapInformation']);

    Route::get('/map/update-character-location-actions/{character}', ['uses' => 'Api\MapController@updateLocationActions']);

    // Fetch Quests for map:
    Route::get('/map/quests/{character}', ['uses' => 'Api\MapController@fetchQuests']);

    Route::get('/map/teleport-coordinates/{character}', ['uses' => 'Api\MapController@fetchTeleportCoordinates']);

    Route::get('/map/set-sail-ports/{character}', ['uses' => 'Api\MapController@fetchSetSailPorts']);

    Route::get('/map/location-details/{location}', ['uses' => 'Api\MapController@getLocationInformation']);

    Route::get('/map/location-droppable-items/{location}', ['uses' => 'Api\MapController@getLocationDroppableQuestItems']);

    Route::get('/map/details/{gameMap}', ['uses' => 'Api\MapController@gameMapDetails']);

    Route::get('/map/players/{character}', ['uses' => 'Api\MapPlayersController@index']);

    Route::get('/map/gem-world/{character}', ['uses' => 'Api\GemWorldController@context']);

    Route::get('/map/gem-world/{character}/progress', ['uses' => 'Api\GemWorldProgressController@current']);

    Route::get('/map/gem-world/{character}/active-scrolls', ['uses' => 'Api\GemWorldProgressController@currentProfileActiveScrolls']);

    Route::get('/map/gem-world/{character}/all-active-scrolls', ['uses' => 'Api\GemWorldProgressController@allActiveScrolls']);

    Route::get('/map/gem-world/{character}/all-profile-participation', ['uses' => 'Api\GemWorldProgressController@allProfileParticipation']);

    // Education acknowledgment is a read/education action, not movement, so it stays outside throttle:moving and is.character.exploring.
    Route::post('/map/gem-world/acknowledge-introduction/{character}', ['uses' => 'Api\GemWorldController@acknowledgeIntroduction']);

    Route::group(['middleware' => 'throttle:moving'], function () {

        // Map Movement:
        Route::post('/move/{character}', ['uses' => 'Api\MapController@move']);

        Route::middleware(['is.character.exploring'])->group(function () {
            // Set Sail:
            Route::post('/map/set-sail/{character}', ['uses' => 'Api\MapController@setSail']);

            // Teleport:
            Route::post('/map/teleport/{character}', ['uses' => 'Api\MapController@teleport']);

            // Traverse the player:
            Route::post('/map/traverse/{character}', ['uses' => 'Api\MapController@traverse']);

            // Gem World entry/exit:
            Route::post('/map/gem-world/enter/{character}', ['uses' => 'Api\GemWorldController@enter']);

            Route::post('/map/gem-world/exit/{character}', ['uses' => 'Api\GemWorldController@exit']);
        });

    });
});
