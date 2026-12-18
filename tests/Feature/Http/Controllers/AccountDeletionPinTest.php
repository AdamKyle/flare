<?php

namespace Tests\Feature\Http\Controllers;

use App\Flare\Models\Character;
use App\Flare\Models\GameRace;
use App\Flare\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateClass;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateGameSkill;
use Tests\Traits\CreateItem;
use Tests\Traits\CreatePassiveSkill;
use Tests\Traits\CreateRace;
use Tests\Traits\CreateUser;

class AccountDeletionPinTest extends TestCase
{
    use CreateClass, CreateGameMap, CreateGameSkill, CreateItem, CreatePassiveSkill, CreateRace, CreateUser, RefreshDatabase;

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

    public function test_another_user_cannot_delete_the_account(): void
    {
        $otherUser = $this->createUser();

        $response = $this->actingAs($otherUser)->post(route('delete.account', $this->character->user));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'You cannot do that.');
        $this->assertFalse($this->character->user->refresh()->will_be_deleted);
    }

    public function test_the_owner_deletes_their_own_account(): void
    {
        $userId = $this->character->user->id;

        $response = $this->actingAs($this->character->user)->post(route('delete.account', $this->character->user));

        $response->assertRedirect('/');
        $response->assertSessionHas('success', 'Account deletion underway. You will receive one last email when it\'s done.');
        $this->assertGuest();
        $this->assertNull(User::find($userId));
    }

    public function test_another_user_cannot_reset_the_character(): void
    {
        $otherUser = $this->createUser();

        $response = $this->actingAs($otherUser)->post(route('reset.account', $this->character->user));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'You cannot do that.');
        $this->assertTrue(Character::where('id', $this->character->id)->exists());
    }

    public function test_the_owner_re_rolls_into_a_new_race_and_base_class(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $newClass = $this->createClass();
        $newRace = $this->createRace(['id' => max(GameRace::max('id'), $newClass->id) + 1]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'race' => $newRace->id,
            'class' => $newClass->id,
        ]);

        $response->assertRedirect(route('game'));
        $response->assertSessionHas('success', 'Character has been re-rolled!');

        $reRolledCharacter = $this->character->user->refresh()->character;

        $this->assertSame($this->character->name, $reRolledCharacter->name);
        $this->assertSame($newRace->id, $reRolledCharacter->game_race_id);
        $this->assertSame($newClass->id, $reRolledCharacter->game_class_id);
        $this->assertTrue($this->character->user->refresh()->guide_enabled);
    }

    public function test_the_owner_re_rolls_into_the_current_race_and_class_when_none_is_sent(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user));

        $response->assertRedirect(route('game'));

        $reRolledCharacter = $this->character->user->refresh()->character;

        $this->assertNotSame($this->character->id, $reRolledCharacter->id);
        $this->assertSame($this->character->game_race_id, $reRolledCharacter->game_race_id);
        $this->assertSame($this->character->game_class_id, $reRolledCharacter->game_class_id);
        $this->assertTrue($this->character->user->refresh()->guide_enabled);
    }

    public function test_the_owner_re_rolls_into_the_current_race_and_class_when_the_form_sends_none(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $response = $this->actingAs($this->character->user)->post(route('reset.account', $this->character->user), [
            'race' => '',
            'class' => '',
        ]);

        $response->assertRedirect(route('game'));

        $reRolledCharacter = $this->character->user->refresh()->character;

        $this->assertNotSame($this->character->id, $reRolledCharacter->id);
        $this->assertSame($this->character->game_race_id, $reRolledCharacter->game_race_id);
        $this->assertSame($this->character->game_class_id, $reRolledCharacter->game_class_id);
        $this->assertTrue($this->character->user->refresh()->guide_enabled);
    }
}
