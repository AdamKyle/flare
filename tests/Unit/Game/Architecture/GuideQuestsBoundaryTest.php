<?php

arch('core progress events do not depend on guide quests')
    ->expect([
        'App\Game\Core\Events\CharacterProgressChanged',
        'App\Game\Core\Events\GameProgressionChanged',
    ])
    ->not->toUse('App\Game\GuideQuests');

arch('kingdoms report progress without depending on guide quests')
    ->expect('App\Game\Kingdoms')
    ->not->toUse('App\Game\GuideQuests');

arch('passive skills report progress without depending on guide quests')
    ->expect('App\Game\PassiveSkills')
    ->not->toUse('App\Game\GuideQuests');

arch('automation reports progress without depending on guide quests')
    ->expect('App\Game\Automation')
    ->not->toUse('App\Game\GuideQuests');

arch('game events report progress without depending on guide quests')
    ->expect('App\Game\Events')
    ->not->toUse('App\Game\GuideQuests');

arch('only guide quests queue the guide quest progress check job')
    ->expect('App\Game\GuideQuests\Jobs\CheckGuideQuestProgress')
    ->toOnlyBeUsedIn('App\Game\GuideQuests');
