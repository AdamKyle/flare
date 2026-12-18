<?php

Route::middleware('throttle:20,1,items')->group(function () {
    Route::get('/calendar/fetch-upcoming-events', ['uses' => 'Api\EventCalendarController@loadEvents']);

    Route::get('/items-list', ['uses' => 'Api\ItemsController@fetchCraftableItems']);
    Route::get('/items-list-for-type', ['uses' => 'Api\ItemsController@fetchSpecificSet']);
});
