<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserLoginDurationIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_indexes_the_lookup_of_open_sessions(): void
    {
        $indexed = Schema::hasIndex('user_login_durations', ['logged_out_at', 'duration_in_seconds', 'last_heart_beat', 'user_id']);

        $this->assertTrue($indexed);
    }

    public function test_indexes_the_login_time(): void
    {
        $indexed = Schema::hasIndex('user_login_durations', ['logged_in_at']);

        $this->assertTrue($indexed);
    }
}
