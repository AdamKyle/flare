<?php

namespace Tests\Console\Character;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateBatchCrafting;

class FastForwardBatchCraftingTest extends TestCase
{
    use CreateBatchCrafting, RefreshDatabase;

    private ?string $originalEnvironment = null;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2027-01-02 12:00:00'));

        $this->originalEnvironment = $this->app['env'];
        $this->app['env'] = 'local';
    }

    protected function tearDown(): void
    {
        $this->app['env'] = $this->originalEnvironment;

        Carbon::setTestNow();

        parent::tearDown();

        $this->originalEnvironment = null;
    }

    public function test_the_running_experience_batch_start_moves_back_by_the_hours_and_nothing_else_changes(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->updateUser(['email' => 'fast-forward@test.com'])->getCharacter();
        $batchCrafting = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'craft',
            'started_at' => now()->subMinutes(5),
            'ends_at' => now()->addHours(8),
            'completed_at' => null,
            'cancelled_at' => null,
            'progress' => ['craft_mode' => 'experience'],
        ]);

        $this->artisan('fast-forward:batch-crafting', ['name' => $character->name, 'hours' => 1])->assertExitCode(0);

        $batchCrafting = $batchCrafting->refresh();

        $this->assertSame('2027-01-02 10:55:00', $batchCrafting->started_at->toDateTimeString());
        $this->assertSame('2027-01-02 20:00:00', $batchCrafting->ends_at->toDateTimeString());
        $this->assertNull($batchCrafting->completed_at);
        $this->assertNull($batchCrafting->cancelled_at);
    }

    public function test_a_running_experience_batch_is_chosen_over_a_more_recently_started_finished_one(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->updateUser(['email' => 'fast-forward@test.com'])->getCharacter();
        $running = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'alchemy',
            'started_at' => now()->subHours(3),
            'completed_at' => null,
            'cancelled_at' => null,
            'progress' => ['alchemy_mode' => 'experience'],
        ]);
        $finished = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'craft',
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(30),
            'cancelled_at' => null,
            'progress' => ['craft_mode' => 'experience'],
        ]);

        $this->artisan('fast-forward:batch-crafting', ['name' => $character->name, 'hours' => 2])->assertExitCode(0);

        $this->assertSame('2027-01-02 07:00:00', $running->refresh()->started_at->toDateTimeString());
        $this->assertSame('2027-01-02 11:00:00', $finished->refresh()->started_at->toDateTimeString());
    }

    public function test_with_none_running_the_most_recently_started_experience_batch_is_chosen_and_other_modes_are_ignored(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->updateUser(['email' => 'fast-forward@test.com'])->getCharacter();
        $older = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'trinketry',
            'started_at' => now()->subHours(6),
            'completed_at' => now()->subHours(5),
            'cancelled_at' => null,
            'progress' => ['trinketry_mode' => 'experience'],
        ]);
        $recent = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'craft',
            'started_at' => now()->subHours(2),
            'completed_at' => null,
            'cancelled_at' => now()->subHour(),
            'progress' => ['craft_mode' => 'experience'],
        ]);
        $goldRun = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'craft',
            'started_at' => now()->subMinutes(10),
            'completed_at' => null,
            'cancelled_at' => null,
            'progress' => ['craft_mode' => 'specific_item'],
        ]);

        $this->artisan('fast-forward:batch-crafting', ['name' => $character->name, 'hours' => 1])->assertExitCode(0);

        $this->assertSame('2027-01-02 09:00:00', $recent->refresh()->started_at->toDateTimeString());
        $this->assertSame('2027-01-02 06:00:00', $older->refresh()->started_at->toDateTimeString());
        $this->assertSame('2027-01-02 11:50:00', $goldRun->refresh()->started_at->toDateTimeString());
    }

    public function test_a_character_whose_email_is_not_a_test_email_is_refused_and_unchanged(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->updateUser(['email' => 'player@example.com'])->getCharacter();
        $batchCrafting = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'craft',
            'started_at' => now()->subMinutes(5),
            'completed_at' => null,
            'cancelled_at' => null,
            'progress' => ['craft_mode' => 'experience'],
        ]);

        $this->artisan('fast-forward:batch-crafting', ['name' => $character->name, 'hours' => 1])
            ->expectsOutput('Only characters whose email ends in @test.com can be changed.')
            ->assertExitCode(1);

        $this->assertSame('2027-01-02 11:55:00', $batchCrafting->refresh()->started_at->toDateTimeString());
    }

    public function test_the_command_is_refused_outside_the_local_environment(): void
    {
        $this->app['env'] = 'production';

        $character = (new CharacterFactory)->createBaseCharacter()->updateUser(['email' => 'fast-forward@test.com'])->getCharacter();
        $batchCrafting = $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => 'craft',
            'started_at' => now()->subMinutes(5),
            'completed_at' => null,
            'cancelled_at' => null,
            'progress' => ['craft_mode' => 'experience'],
        ]);

        $this->artisan('fast-forward:batch-crafting', ['name' => $character->name, 'hours' => 1])
            ->expectsOutput('This command can only be run in the local environment.')
            ->assertExitCode(1);

        $this->assertSame('2027-01-02 11:55:00', $batchCrafting->refresh()->started_at->toDateTimeString());
    }
}
