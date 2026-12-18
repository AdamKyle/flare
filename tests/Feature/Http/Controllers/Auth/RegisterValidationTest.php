<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Flare\Models\GameClass;
use App\Flare\Models\GameRace;
use App\Flare\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateClass;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateRace;

class RegisterValidationTest extends TestCase
{
    use CreateClass, CreateGameMap, CreateRace, RefreshDatabase;

    private ?GameRace $race = null;

    private ?GameClass $class = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createGameMap(['default' => true]);

        $this->race = $this->createRace();
        $this->class = $this->createClass();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->race = null;
        $this->class = null;
    }

    public function test_refuses_a_registration_with_a_race_that_does_not_exist(): void
    {
        $response = $this->post('/register', [
            'email' => 'forged@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'ForgedOne',
            'race' => GameRace::max('id') + 1,
            'class' => $this->class->id,
        ]);

        $response->assertSessionHasErrors('race');
        $this->assertFalse(User::where('email', 'forged@test.com')->exists());
    }

    public function test_refuses_a_registration_with_a_class_that_does_not_exist(): void
    {
        $response = $this->post('/register', [
            'email' => 'forged@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'ForgedOne',
            'race' => $this->race->id,
            'class' => GameClass::max('id') + 1,
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertFalse(User::where('email', 'forged@test.com')->exists());
    }

    public function test_refuses_a_registration_into_a_class_locked_behind_one_class(): void
    {
        $lockedClass = $this->createClass(['primary_required_class_id' => $this->class->id]);

        $response = $this->post('/register', [
            'email' => 'forged@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'ForgedOne',
            'race' => $this->race->id,
            'class' => $lockedClass->id,
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertFalse(User::where('email', 'forged@test.com')->exists());
    }

    public function test_refuses_a_registration_into_a_class_locked_behind_a_second_class(): void
    {
        $lockedClass = $this->createClass(['secondary_required_class_id' => $this->class->id]);

        $response = $this->post('/register', [
            'email' => 'forged@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'ForgedOne',
            'race' => $this->race->id,
            'class' => $lockedClass->id,
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertFalse(User::where('email', 'forged@test.com')->exists());
    }

    public function test_refuses_a_registration_with_a_race_sent_as_a_list(): void
    {
        $response = $this->post('/register', [
            'email' => 'forged@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'ForgedOne',
            'race' => [$this->race->id],
            'class' => $this->class->id,
        ]);

        $response->assertSessionHasErrors('race');
        $this->assertFalse(User::where('email', 'forged@test.com')->exists());
    }

    public function test_refuses_a_registration_with_a_class_sent_as_a_list(): void
    {
        $response = $this->post('/register', [
            'email' => 'forged@test.com',
            'password' => 'password-one',
            'password_confirmation' => 'password-one',
            'name' => 'ForgedOne',
            'race' => $this->race->id,
            'class' => [$this->class->id],
        ]);

        $response->assertSessionHasErrors('class');
        $this->assertFalse(User::where('email', 'forged@test.com')->exists());
    }
}
