<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Flare\Models\GameClass;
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
use Tests\Traits\CreateUsersWithIp;

class RegisterPinTest extends TestCase
{
    use CreateClass, CreateGameMap, CreateGameSkill, CreateItem, CreatePassiveSkill, CreateRace, CreateUser, CreateUsersWithIp, RefreshDatabase;

    private ?GameRace $race = null;

    private ?GameClass $class = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.disabled_reg_and_login' => false]);

        $this->race = $this->createRace();
        $this->class = $this->createClass(['str_mod' => 2, 'damage_stat' => 'str']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->race = null;
        $this->class = null;
    }

    public function test_registers_a_user_and_character_with_a_base_race_and_class(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);

        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $user = User::where('email', 'newplayer@test.com')->first();

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('NewPlayer', $user->character->name);
        $this->assertSame($this->race->id, $user->character->game_race_id);
        $this->assertSame($this->class->id, $user->character->game_class_id);
    }

    public function test_refuses_a_registration_with_a_character_name_already_taken(): void
    {
        $this->createGameMap(['default' => true]);

        $takenName = (new CharacterFactory)->createBaseCharacter()->getCharacter()->name;

        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => $takenName,
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertFalse(User::where('email', 'newplayer@test.com')->exists());
    }

    public function test_refuses_a_registration_from_a_banned_address(): void
    {
        $this->createGameMap(['default' => true]);
        $this->createUser(['is_banned' => true, 'ip_address' => '127.0.0.1']);

        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHas('error', 'You have been banned until: Forever.');
        $this->assertGuest();
        $this->assertFalse(User::where('email', 'newplayer@test.com')->exists());
    }

    public function test_refuses_a_registration_from_an_address_banned_until_a_date(): void
    {
        config(['app.timezone' => 'America/Edmonton']);
        date_default_timezone_set('America/Edmonton');
        $this->createGameMap(['default' => true]);
        $this->createUser([
            'is_banned' => true,
            'ip_address' => '127.0.0.1',
            'unbanned_at' => '2027-01-05 14:30:00',
        ]);

        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHas('error', 'You have been banned until: Tuesday 5th of January 2027 02:30:00 PM America/Edmonton.');
        $this->assertGuest();
        $this->assertFalse(User::where('email', 'newplayer@test.com')->exists());
    }

    public function test_refuses_a_registration_when_no_default_map_exists(): void
    {
        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHas('error', 'No game map has been set as default or created. Registration is disabled.');
        $this->assertFalse(User::where('email', 'newplayer@test.com')->exists());
    }

    public function test_refuses_a_registration_from_an_address_with_ten_accounts(): void
    {
        config(['app.env' => 'production']);

        $this->createGameMap(['default' => true]);
        $this->createUsersWithIp(10, '127.0.0.1');

        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHas('error', 'You cannot register anymore characters.');
        $this->assertGuest();
        $this->assertFalse(User::where('email', 'newplayer@test.com')->exists());
    }

    public function test_registers_an_eleventh_account_from_one_address_on_a_local_install(): void
    {
        config(['app.env' => 'local']);

        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);
        $this->createUsersWithIp(10, '127.0.0.1');

        $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $user = User::where('email', 'newplayer@test.com')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registers_from_an_address_with_nine_accounts(): void
    {
        config(['app.env' => 'production']);

        $this->createGameMap(['default' => true]);
        $this->createItem(['type' => 'sword', 'skill_level_required' => 1]);
        $this->createPassiveSkill();
        $this->createGameSkill(['game_class_id' => null]);
        $this->createUsersWithIp(9, '127.0.0.1');

        $response = $this->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs(User::where('email', 'newplayer@test.com')->first());
    }

    public function test_redirects_a_signed_in_user_away_from_registration(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->post('/register', [
            'email' => 'newplayer@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'NewPlayer',
            'race' => $this->race->id,
            'class' => $this->class->id,
        ]);

        $response->assertRedirect('/home');
        $this->assertFalse(User::where('email', 'newplayer@test.com')->exists());
    }

    public function test_registration_form_lists_races_and_only_base_classes(): void
    {
        $this->createClass(['name' => 'LockedByPrimary', 'primary_required_class_id' => $this->class->id]);
        $this->createClass(['name' => 'LockedBySecondary', 'secondary_required_class_id' => $this->class->id]);

        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee($this->race->name);
        $response->assertSee($this->class->name);
        $response->assertDontSee('LockedByPrimary');
        $response->assertDontSee('LockedBySecondary');
    }
}
