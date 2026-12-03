<?php

arch('whos playing contracts do not depend on whos playing implementation namespaces')
    ->expect('App\Game\Info\WhosPlaying\Contracts')
    ->not->toUse([
        'App\Game\Info\WhosPlaying\Services',
        'App\Game\Info\WhosPlaying\Transformers',
        'App\Game\Info\WhosPlaying\Controllers',
        'App\Game\Info\WhosPlaying\Requests',
        'App\Game\Info\WhosPlaying\Providers',
    ]);

arch('the online map players contract and values do not expose eloquent models or query builders')
    ->expect([
        'App\Game\Info\WhosPlaying\Contracts',
        'App\Game\Info\WhosPlaying\Values\OnlineMapPlayer',
        'App\Game\Info\WhosPlaying\Values\OnlineMapPlayersPage',
    ])
    ->not->toUse(['App\Flare\Models', 'Illuminate\Database']);

arch('maps does not depend on whos playing implementation namespaces')
    ->expect('App\Game\Maps')
    ->not->toUse([
        'App\Game\Info\WhosPlaying\Services',
        'App\Game\Info\WhosPlaying\Transformers',
        'App\Game\Info\WhosPlaying\Controllers',
        'App\Game\Info\WhosPlaying\Requests',
        'App\Game\Info\WhosPlaying\Providers',
    ]);

arch('the map players controller depends on the online map players contract')
    ->expect('App\Game\Maps\Controllers\Api\MapPlayersController')
    ->toUse('App\Game\Info\WhosPlaying\Contracts\OnlineMapPlayersQuery');
