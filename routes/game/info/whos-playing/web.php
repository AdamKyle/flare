<?php

Route::get('/whos-playing', ['as' => 'game.whos-playing', 'uses' => 'WhosPlayingPageController@index']);
