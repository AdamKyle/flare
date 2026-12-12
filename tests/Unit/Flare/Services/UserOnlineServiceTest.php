<?php

namespace Tests\Unit\Flare\Services;

use App\Flare\Models\User;
use App\Flare\Services\UserOnlineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserSession;

class UserOnlineServiceTest extends TestCase
{
    use CreateUser, CreateUserSession, RefreshDatabase;

    private ?User $user = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->user = null;
    }

    public function test_is_online_true_when_a_session_exists_for_the_user(): void
    {
        $this->createUserSession($this->user);

        $this->assertTrue(resolve(UserOnlineService::class)->isOnline($this->user));
    }

    public function test_is_online_false_when_no_session_exists_for_the_user(): void
    {
        $this->assertFalse(resolve(UserOnlineService::class)->isOnline($this->user));
    }
}
