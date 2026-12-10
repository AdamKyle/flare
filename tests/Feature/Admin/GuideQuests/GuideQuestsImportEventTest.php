<?php

namespace Tests\Feature\Admin\GuideQuests;

use App\Admin\Import\GuideQuests\GuideQuests;
use App\Flare\Models\GuideQuest;
use App\Game\Core\Events\GameProgressionChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;
use Tests\Traits\CreateGuideQuestsWorkbookFile;

class GuideQuestsImportEventTest extends TestCase
{
    use CreateGuideQuestsWorkbookFile, RefreshDatabase;

    public function test_importing_a_guide_quest_workbook_reports_a_game_wide_change_once(): void
    {
        $path = $this->createGuideQuestsWorkbookFile([
            ['name' => 'Imported Guide Quest', 'instructions' => 'Instructions', 'xp_reward' => 10],
        ]);

        $importedQuestExistedAtDispatch = [];
        Event::listen(GameProgressionChanged::class, function () use (&$importedQuestExistedAtDispatch) {
            $importedQuestExistedAtDispatch[] = GuideQuest::where('name', 'Imported Guide Quest')->exists();
        });

        Excel::import(new GuideQuests, $path);

        $this->assertSame([true], $importedQuestExistedAtDispatch);
    }
}
