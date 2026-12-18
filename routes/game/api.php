<?php

Route::group(['middleware' => ['auth', 'throttle:100,1,core', 'update.player-activity']], function () {
    Route::get('/calendar/events', ['uses' => 'Api\EventCalendarController@loadEvents']);

    Route::get('/item-details/{item}', ['uses' => 'Api\ItemDetailsController@show']);

    Route::get('/game-data/races/{gameRace}', ['uses' => 'Api\GameDataDetailsController@race']);
    Route::get('/game-data/classes/{gameClass}', ['uses' => 'Api\GameDataDetailsController@gameClass']);
});

Route::group(['middleware' => ['auth', 'throttle:100,1,core', 'is.character.who.they.say.they.are', 'update.player-activity']], function () {
    Route::get('/update-character-timers/{character}', ['uses' => 'Api\TimersController@updateTimersForCharacter']);

    Route::post('/suggestions-and-bugs/{character}', ['uses' => 'Api\SuggestionsAndBugsController@submitEntry']);

    Route::post('/update-player-flags/turn-off-intro/{character}', ['uses' => 'Api\UpdateCharacterFlagsController@turnOffIntro']);
});

Route::group(['middleware' => ['auth', 'throttle:100,1,core', 'session.time.tracking']], function () {
    Route::post('/game-heart-beat', ['uses' => 'Api\GameHeartBeatController@heartBeat']);
});
