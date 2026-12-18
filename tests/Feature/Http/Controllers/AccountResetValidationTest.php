<?php

namespace Tests\Feature\Http\Controllers;

use App\Flare\Models\Character;
use App\Flare\Models\GameClass;
use App\Flare\Models\GameRace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateClass;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateGameSkill;
use Tests\Traits\CreateItem;
use Tests\Traits\CreatePassiveSkill;

class AccountResetValidationTest extends TestCase
{
    use CreateClass, CreateGameMap, CreateGameSkill, CreateItem, CreatePassiveSkill, RefreshDatabase;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_refuses_a_reset_with_a_race_that_does_not_exist_and_keeps_the_character(): void
    {
        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'race' => GameRace::max('id') + 1,
        ]);

        $response->assertSessionHasErrors('race');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }

    public function test_refuses_a_reset_with_a_class_that_does_not_exist_and_keeps_the_character(): void
    {
        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'class' => GameClass::max('id') + 1,
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }

    public function test_refuses_a_reset_with_a_race_sent_as_a_list_and_keeps_the_character(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'race' => [$this->character->game_race_id],
        ]);

        $response->assertSessionHasErrors('race');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }

    public function test_refuses_a_reset_with_a_class_sent_as_a_list_and_keeps_the_character(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'class' => [$this->character->game_class_id],
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }

    public function test_refuses_a_reset_into_a_class_locked_behind_one_class_and_keeps_the_character(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $lockedClass = $this->createClass(['primary_required_class_id' => $this->character->game_class_id]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'class' => $lockedClass->id,
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }

    public function test_refuses_a_reset_into_a_class_locked_behind_a_second_class_and_keeps_the_character(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $lockedClass = $this->createClass(['secondary_required_class_id' => $this->character->game_class_id]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'class' => $lockedClass->id,
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }
}
