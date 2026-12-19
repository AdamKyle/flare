<?php

namespace Tests\Unit\Flare\Services;

use App\Flare\Models\User;
use App\Flare\Services\RegisterUserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateUser;

class RegisterUserServiceTest extends TestCase
{
    use CreateUser, RefreshDatabase;

    public function test_refuses_an_email_that_is_already_registered(): void
    {
        $this->createUser(['email' => 'taken@test.com']);

        $result = resolve(RegisterUserService::class)->registerUser('taken@test.com', 'password-one', '127.0.0.2');

        $this->assertSame(422, $result['status']);
        $this->assertSame('That email address is already registered.', $result['message']);
        $this->assertSame(1, User::where('email', 'taken@test.com')->count());
    }
}
