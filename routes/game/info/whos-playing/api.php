<?php

Route::get('/summary', ['uses' => 'WhosPlayingController@summary']);
Route::get('/characters', ['uses' => 'WhosPlayingController@characters']);
