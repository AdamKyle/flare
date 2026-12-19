<?php

namespace Tests\Feature\Http\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateUser;

class AccountResetMissingCharacterTest extends TestCase
{
    use CreateUser, RefreshDatabase;

    public function test_a_user_with_no_character_gets_an_error_instead_of_a_reset(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->post(route('reset.account', $user));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'You have no character to reset.');
        $this->assertNull($user->refresh()->character);
    }
}
