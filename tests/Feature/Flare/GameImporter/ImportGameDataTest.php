<?php

namespace Tests\Feature\Flare\GameImporter;

use App\Admin\Import\LocationTemplates\LocationTemplatesImport;
use App\Admin\Kingdoms\Imports\KingdomsImport;
use App\Admin\LocationGems\Imports\LocationGemsImport;
use App\Admin\MapGems\Imports\MapGemsImport;
use App\Flare\GameImporter\Values\ExcelMapper;
use App\Flare\GemWorldGeneration\Values\GeneratedGemMapType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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

    public function test_missing_world_gems_map_file_reports_error_and_does_not_import(): void
    {
        File::shouldReceive('exists')
            ->once()
            ->with(resource_path('data-imports').'/World Gems/map-gems.xlsx')
            ->andReturn(false);

        Excel::shouldReceive('import')->never();

        $this->artisan('import:game-data', ['dirName' => 'World Gems'])
            ->expectsOutputToContain('Missing file: resources/data-imports/World Gems/map-gems.xlsx')
            ->assertExitCode(0);
    }

    public function test_missing_world_gems_location_file_reports_error_and_does_not_import(): void
    {
        File::shouldReceive('exists')
            ->once()
            ->with(resource_path('data-imports').'/World Gems/map-gems.xlsx')
            ->andReturn(true);

        File::shouldReceive('exists')
            ->once()
            ->with(resource_path('data-imports').'/World Gems/location-gems.xlsx')
            ->andReturn(false);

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

    public function test_normal_mapped_directory_delegates_each_file_to_excel_mapper(): void
    {
        $excelMapper = Mockery::mock(ExcelMapper::class);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->with('Skills', resource_path('data-imports').'/Skills/item-skills.xlsx', 0);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->with('Skills', resource_path('data-imports').'/Skills/skills.xlsx', 1);

        $this->app->instance(ExcelMapper::class, $excelMapper);

        $this->artisan('import:game-data', ['dirName' => 'Skills'])->assertExitCode(0);
    }

    public function test_core_imports_keeps_races_classes_class_specials_custom_order(): void
    {
        $excelMapper = Mockery::mock(ExcelMapper::class);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->ordered()
            ->with('Core Imports', resource_path('data-imports').'/Core Imports/game_races.xlsx', 0);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->ordered()
            ->with('Core Imports', resource_path('data-imports').'/Core Imports/game_classes.xlsx', 1);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->ordered()
            ->with('Core Imports', resource_path('data-imports').'/Core Imports/class-specials.xlsx', 2);

        $this->app->instance(ExcelMapper::class, $excelMapper);

        $this->artisan('import:game-data', ['dirName' => 'Core Imports'])->assertExitCode(0);
    }

    public function test_kingdom_files_remain_reversed(): void
    {
        Storage::fake('data-imports');
        Storage::disk('data-imports')->put('Kingdoms/a-first.xlsx', 'contents');
        Storage::disk('data-imports')->put('Kingdoms/b-second.xlsx', 'contents');

        $excelMapper = Mockery::mock(ExcelMapper::class);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->ordered()
            ->with('Kingdoms', resource_path('data-imports').'/Kingdoms/b-second.xlsx', 0);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->ordered()
            ->with('Kingdoms', resource_path('data-imports').'/Kingdoms/a-first.xlsx', 1);

        $this->app->instance(ExcelMapper::class, $excelMapper);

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

        $excelMapper = Mockery::mock(ExcelMapper::class);
        $excelMapper->shouldReceive('importFile')
            ->once()
            ->with('Skills', resource_path('data-imports').'/Skills/skills.xlsx', 0);

        $this->app->instance(ExcelMapper::class, $excelMapper);

        $this->artisan('import:game-data', ['dirName' => 'Skills'])->assertExitCode(0);
    }
}
