<?php

arch('admin does not depend on whos playing implementation namespaces')
    ->expect('App\Admin')
    ->not->toUse([
        'App\Game\Info\WhosPlaying\Services',
        'App\Game\Info\WhosPlaying\Transformers',
        'App\Game\Info\WhosPlaying\Controllers',
        'App\Game\Info\WhosPlaying\Requests',
        'App\Game\Info\WhosPlaying\Providers',
    ]);

arch('the admin statistics dashboard depends on the online characters contract')
    ->expect('App\Admin\Services\AdminStatisticsDashboardService')
    ->toUse('App\Game\Info\WhosPlaying\Contracts\OnlineCharactersQuery');

arch('the online characters row does not expose eloquent models or query builders')
    ->expect('App\Game\Info\WhosPlaying\Values\OnlineCharacterRow')
    ->not->toUse(['App\Flare\Models', 'Illuminate\Database']);
