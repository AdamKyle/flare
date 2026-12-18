<?php

Route::middleware(['auth', 'throttle:100,1,npcs', 'is.character.who.they.say.they.are'])->group(function () {
    Route::get('/npc-details/{npc}', ['uses' => 'Api\NpcsController@show']);
});
