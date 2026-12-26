<?php

namespace Tests\Feature\Flare\GameImporter;

use App\Admin\Classes\Imports\ClassesImport;
use App\Admin\ClassMasteries\Imports\ClassMasteriesImport;
use App\Admin\Import\ItemSkills\ItemSkillsImport;
use App\Admin\Import\LocationTemplates\LocationTemplatesImport;
use App\Admin\Kingdoms\Imports\KingdomsImport;
use App\Admin\LocationGems\Imports\LocationGemsImport;
use App\Admin\MapGems\Imports\MapGemsImport;
use App\Admin\Races\Imports\RacesImport;
use App\Admin\Skills\Imports\SkillsImport;
use App\Flare\GemWorldGeneration\Values\GeneratedGemMapType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Mockery;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateLocation;

class ImportGameDataTest extends TestCase
{
    use CreateGameMap, CreateLocation, RefreshDatabase;

    public function test_import_game_data_can_re_import_location_templates(): void
    {
        Excel::shouldReceive('import')
            ->once()
            ->with(
                Mockery::type(LocationTemplatesImport::class),
                resource_path('data-imports').'/Location Templates/location_templates.xlsx'
            );

        $this->artisan('import:game-data', ['dirName' => 'Location Templates'])->assertExitCode(0);
    }

    public function test_import_game_data_still_imports_world_gems(): void
    {
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(
                Mockery::type(MapGemsImport::class),
                resource_path('data-imports').'/World Gems/map-gems.xlsx'
            );

        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(
                Mockery::type(LocationGemsImport::class),
                resource_path('data-imports').'/World Gems/location-gems.xlsx'
            );

        $this->artisan('import:game-data', ['dirName' => 'World Gems'])->assertExitCode(0);
    }

    public function test_world_gems_import_reports_a_missing_map_gems_workbook_and_imports_nothing(): void
    {
        Storage::fake('data-imports');
        Storage::disk('data-imports')->put('Kingdoms/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('World Gems/location-gems.xlsx', 'contents');

        Excel::shouldReceive('import')->never();

        $this->artisan('import:game-data', ['dirName' => 'World Gems'])
            ->expectsOutputToContain('Missing file: resources/data-imports/World Gems/map-gems.xlsx')
            ->assertExitCode(0);
    }

    public function test_world_gems_import_reports_a_missing_location_gems_workbook_and_imports_nothing(): void
    {
        Storage::fake('data-imports');
        Storage::disk('data-imports')->put('Kingdoms/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('World Gems/map-gems.xlsx', 'contents');

        Excel::shouldReceive('import')->never();

        $this->artisan('import:game-data', ['dirName' => 'World Gems'])
            ->expectsOutputToContain('Missing file: resources/data-imports/World Gems/location-gems.xlsx')
            ->assertExitCode(0);
    }

    public function test_invalid_dir_name_reports_no_directory_error(): void
    {
        $this->artisan('import:game-data', ['dirName' => 'Not A Real Directory'])
            ->expectsOutputToContain('No directory in data-imports for: Not A Real Directory')
            ->assertExitCode(0);
    }

    public function test_normal_mapped_directory_imports_each_file_with_its_mapped_import(): void
    {
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(ItemSkillsImport::class), resource_path('data-imports').'/Skills/item-skills.xlsx');
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(SkillsImport::class), resource_path('data-imports').'/Skills/skills.xlsx');

        $this->artisan('import:game-data', ['dirName' => 'Skills'])->assertExitCode(0);
    }

    public function test_core_imports_keeps_races_classes_class_specials_custom_order(): void
    {
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(RacesImport::class), resource_path('data-imports').'/Core Imports/game_races.xlsx');
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(ClassesImport::class), resource_path('data-imports').'/Core Imports/game_classes.xlsx');
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(ClassMasteriesImport::class), resource_path('data-imports').'/Core Imports/class-specials.xlsx');

        $this->artisan('import:game-data', ['dirName' => 'Core Imports'])->assertExitCode(0);
    }

    public function test_kingdom_files_remain_reversed(): void
    {
        Storage::fake('data-imports');
        Storage::disk('data-imports')->put('Kingdoms/a-first.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdoms/b-second.xlsx', 'contents');

        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(KingdomsImport::class), resource_path('data-imports').'/Kingdoms/b-second.xlsx');
        Excel::shouldReceive('import')
            ->once()
            ->ordered()
            ->with(Mockery::type(KingdomsImport::class), resource_path('data-imports').'/Kingdoms/a-first.xlsx');

        $this->artisan('import:game-data', ['dirName' => 'Kingdoms'])->assertExitCode(0);
    }

    public function test_full_import_completes_without_workbooks_for_unused_directories(): void
    {
        Storage::fake('data-imports');
        Storage::fake('data-maps');
        Storage::disk('data-imports')->put('Locations Give Items/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Core Imports/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Skills/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Items/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Weapons/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Armour/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Affixes/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdoms/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdom Passive Skills/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Npcs/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Monsters/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Raids/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Quests/workbook.xlsx', 'contents');

        Excel::shouldReceive('import')->times(18);

        $this->artisan('import:game-data')->expectsOutput('All done! :D - Enjoy!')->assertExitCode(0);
    }

    public function test_full_import_applies_base_map_modifiers(): void
    {
        Storage::fake('data-imports');
        Storage::fake('data-maps');
        Storage::disk('data-imports')->put('Locations Give Items/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Core Imports/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Skills/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Items/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Weapons/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Armour/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Affixes/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdoms/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdom Passive Skills/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Npcs/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Monsters/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Raids/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Quests/workbook.xlsx', 'contents');

        Excel::shouldReceive('import')->times(18);

        $shadowPlane = $this->createGameMap([
            'name' => 'Shadow Plane',
            'xp_bonus' => 0,
            'skill_training_bonus' => 0,
            'drop_chance_bonus' => 0,
            'enemy_stat_bonus' => 0,
            'character_attack_reduction' => 0,
            'can_traverse' => false,
        ]);

        $requiredLocation = $this->createLocation(['game_map_id' => $shadowPlane->id]);

        $shadowPlane->update(['required_location_id' => $requiredLocation->id]);

        $this->artisan('import:game-data')->assertExitCode(0);

        $shadowPlane->refresh();

        $this->assertEquals(0.05, $shadowPlane->xp_bonus);
        $this->assertEquals(0.05, $shadowPlane->skill_training_bonus);
        $this->assertEquals(0.15, $shadowPlane->drop_chance_bonus);
        $this->assertEquals(0.15, $shadowPlane->enemy_stat_bonus);
        $this->assertEquals(0.15, $shadowPlane->character_attack_reduction);
        $this->assertNull($shadowPlane->required_location_id);
        $this->assertTrue($shadowPlane->can_traverse);
    }

    public function test_full_import_skips_gem_world_maps(): void
    {
        Storage::fake('data-imports');
        Storage::fake('data-maps');
        Storage::disk('data-imports')->put('Locations Give Items/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Core Imports/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Skills/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Items/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Weapons/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Armour/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Affixes/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdoms/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdom Passive Skills/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Npcs/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Monsters/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Raids/workbook.xlsx', 'contents');
        Storage::disk('data-imports')->put('Quests/workbook.xlsx', 'contents');

        Excel::shouldReceive('import')->times(18);

        $shadowPlane = $this->createGameMap(['name' => 'Shadow Plane']);

        $gemWorld = $this->createGameMap([
            'name' => "A Child's Splintered Mind",
            'xp_bonus' => 0.33,
            'can_traverse' => false,
            'generated_map_type' => GeneratedGemMapType::MAP_GEM->value,
            'generated_parent_game_map_id' => $shadowPlane->id,
        ]);

        $this->artisan('import:game-data')->expectsOutput('All done! :D - Enjoy!')->assertExitCode(0);

        $gemWorld->refresh();

        $this->assertEquals(0.33, $gemWorld->xp_bonus);
        $this->assertFalse($gemWorld->can_traverse);
    }

    public function test_kingdoms_directory_runs_the_kingdoms_import(): void
    {
        Storage::fake('data-imports');
        Storage::disk('data-imports')->put('Kingdoms/workbook.xlsx', 'contents');

        Excel::shouldReceive('import')
            ->once()
            ->with(Mockery::type(KingdomsImport::class), resource_path('data-imports').'/Kingdoms/workbook.xlsx');

        $this->artisan('import:game-data', ['dirName' => 'Kingdoms'])->assertExitCode(0);
    }

    public function test_non_xlsx_files_are_ignored_by_fetch_behavior(): void
    {
        Storage::fake('data-imports');
        Storage::disk('data-imports')->put('Kingdoms/kingdoms.xlsx', 'contents');
        Storage::disk('data-imports')->put('Skills/skills.xlsx', 'contents');
        Storage::disk('data-imports')->put('Skills/notes.txt', 'contents');

        Excel::shouldReceive('import')
            ->once()
            ->with(Mockery::type(ItemSkillsImport::class), resource_path('data-imports').'/Skills/skills.xlsx');

        $this->artisan('import:game-data', ['dirName' => 'Skills'])->assertExitCode(0);
    }
}
