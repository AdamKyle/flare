<?php

Route::group(['middleware' => ['auth', 'throttle:100,1,messages']], function () {
    Route::get('/server-message', ['uses' => 'Api\ServerMessageController@generateServerMessage']);
    Route::get('/last-chats', ['uses' => 'Api\FetchMessagesController@fetchChatMessages']);
    Route::get('/announcements', ['uses' => 'Api\AnnouncementsController@fetchAnnouncements']);

    Route::group(['middleware' => 'throttle:chat'], function () {
        Route::post('/public-message', ['uses' => 'Api\PostMessagesController@postPublicMessage']);
        Route::post('/private-message', ['uses' => 'Api\PostMessagesController@sendPrivateMessage']);

        Route::middleware(['is.character.exploring'])->group(function () {
            Route::post('/public-entity/', ['uses' => 'Api\CommandsController@publicEntity']);
        });
    });
});
