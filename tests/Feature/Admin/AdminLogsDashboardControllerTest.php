<?php

namespace Tests\Feature\Admin;

use App\Flare\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreateMonitoredSystemError;
use Tests\Traits\CreateRole;
use Tests\Traits\CreateUser;

class AdminLogsDashboardControllerTest extends TestCase
{
    use CreateMonitoredSystemError, CreateRole, CreateUser, RefreshDatabase;

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createAdmin($this->createAdminRole());
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->admin = null;
    }

    public function test_lists_the_monitored_bug_reports_to_an_admin(): void
    {
        $report = $this->createMonitoredSystemErrorReport(['title' => 'Exploration failed to resume']);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/monitoring/logs/bugs');

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $report->id)
            ->assertJsonPath('0.title', 'Exploration failed to resume');
    }
}
