<?php

Route::get('/summary', ['uses' => 'WhosPlayingController@summary']);
Route::get('/characters', ['uses' => 'WhosPlayingController@characters']);
Route::get('/maps', ['uses' => 'WhosPlayingController@maps']);
Route::get('/session-length', ['uses' => 'WhosPlayingChartController@sessionLength']);
Route::get('/activity', ['uses' => 'WhosPlayingChartController@activity']);
