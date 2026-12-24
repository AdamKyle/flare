<?php

namespace Tests\Unit\Game\Kingdoms\Service;

use App\Game\Kingdoms\Events\UpdateKingdom as UpdateKingdomDetails;
use App\Game\Kingdoms\Events\UpdateKingdomLogs;
use App\Game\Kingdoms\Events\UpdateKingdomQueues;
use App\Game\Kingdoms\Events\UpdateKingdomTable;
use App\Game\Kingdoms\Service\UpdateKingdom;
use App\Game\Kingdoms\Values\KingdomLogStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateKingdom;

class UpdateKingdomTest extends TestCase
{
    use CreateGameMap, CreateKingdom, RefreshDatabase;

    public function test_update_kingdom_sends_the_kingdom_details_to_its_owner_and_its_queues(): void
    {
        Event::fake([UpdateKingdomDetails::class, UpdateKingdomQueues::class]);

        $kingdomManagement = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->kingdomManagement()->assignKingdom();
        $kingdom = $kingdomManagement->getKingdom();
        $user = $kingdomManagement->getUser();

        resolve(UpdateKingdom::class)->updateKingdom($kingdom);

        Event::assertDispatched(UpdateKingdomDetails::class, function (UpdateKingdomDetails $event) use ($kingdom, $user): bool {
            return $event->kingdom['data']['id'] === $kingdom->id
                && $event->broadcastOn()->name === 'private-update-kingdom-'.$user->id;
        });
        Event::assertDispatched(UpdateKingdomQueues::class, function (UpdateKingdomQueues $event) use ($kingdom): bool {
            return $event->kingdomId === $kingdom->id;
        });
    }

    public function test_update_all_kingdoms_sends_the_capital_first_then_kingdoms_by_map(): void
    {
        Event::fake([UpdateKingdomTable::class]);

        $kingdomManagement = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->kingdomManagement();
        $character = $kingdomManagement->getCharacter();
        $firstMapId = $character->map->game_map_id;
        $secondMapId = $this->createGameMap(['name' => 'Second Map'])->id;

        $secondMapKingdom = $kingdomManagement->assignKingdom(['game_map_id' => $secondMapId, 'is_capital' => false])->getKingdom();
        $firstMapKingdom = $kingdomManagement->assignKingdom(['game_map_id' => $firstMapId, 'is_capital' => false])->getKingdom();
        $capitalKingdom = $kingdomManagement->assignKingdom(['game_map_id' => $secondMapId, 'is_capital' => true])->getKingdom();
        $laterFirstMapKingdom = $kingdomManagement->assignKingdom(['game_map_id' => $firstMapId, 'is_capital' => false])->getKingdom();

        resolve(UpdateKingdom::class)->updateKingdomAllKingdoms($character);

        Event::assertDispatched(UpdateKingdomTable::class, function (UpdateKingdomTable $event) use ($capitalKingdom, $firstMapKingdom, $laterFirstMapKingdom, $secondMapKingdom): bool {
            return array_column($event->kingdoms['data'], 'id') === [
                $capitalKingdom->id,
                $firstMapKingdom->id,
                $laterFirstMapKingdom->id,
                $secondMapKingdom->id,
            ];
        });
    }

    public function test_update_kingdom_logs_sends_only_the_characters_logs_newest_first(): void
    {
        Event::fake([UpdateKingdomLogs::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $otherCharacter = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $firstLog = $this->createKingdomLog(['character_id' => $character->id, 'published' => true, 'opened' => false, 'status' => KingdomLogStatus::NOT_WALKED->value]);
        $this->createKingdomLog(['character_id' => $otherCharacter->id, 'published' => true, 'opened' => false, 'status' => KingdomLogStatus::NOT_WALKED->value]);
        $secondLog = $this->createKingdomLog(['character_id' => $character->id, 'published' => true, 'opened' => false, 'status' => KingdomLogStatus::OVER_POPULATED->value]);
        $thirdLog = $this->createKingdomLog(['character_id' => $character->id, 'published' => true, 'opened' => false, 'status' => KingdomLogStatus::NOT_WALKED->value]);

        resolve(UpdateKingdom::class)->updateKingdomLogs($character);

        Event::assertDispatched(UpdateKingdomLogs::class, function (UpdateKingdomLogs $event) use ($firstLog, $secondLog, $thirdLog): bool {
            return array_column($event->logs['data'], 'id') === [
                $thirdLog->id,
                $secondLog->id,
                $firstLog->id,
            ];
        });
    }

    public function test_update_kingdom_logs_for_a_character_marks_a_log_on_their_kingdom_as_theirs_without_a_signed_in_user(): void
    {
        Event::fake([UpdateKingdomLogs::class]);

        $kingdomManagement = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->kingdomManagement()->assignKingdom();
        $character = $kingdomManagement->getCharacter();
        $kingdom = $kingdomManagement->getKingdom();

        $this->createKingdomLog([
            'character_id' => $character->id,
            'to_kingdom_id' => $kingdom->id,
            'published' => true, 'opened' => false, 'status' => KingdomLogStatus::KINGDOM_ATTACKED->value,
        ]);

        resolve(UpdateKingdom::class)->updateKingdomLogs($character, true);

        Event::assertDispatched(UpdateKingdomLogs::class, function (UpdateKingdomLogs $event): bool {
            return $event->logs['data'][0]['is_mine'] === true;
        });
    }
}
