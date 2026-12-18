<?php

Route::middleware('throttle:100,1,whos-playing-page')->group(function () {
    Route::get('/whos-playing', ['as' => 'game.whos-playing', 'uses' => 'WhosPlayingPageController@index']);
});
