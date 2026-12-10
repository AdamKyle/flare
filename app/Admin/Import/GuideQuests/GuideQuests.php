<?php

namespace App\Admin\Import\GuideQuests;

use App\Admin\Import\GuideQuests\Sheets\GuideQuestsSheet;
use App\Admin\Import\GuideQuests\Sheets\GuideQuestWalkthroughStepsSheet;
use App\Game\Core\Events\GameProgressionChanged;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\AfterImport;

class GuideQuests implements Import, WithEvents, WithMultipleSheets
{
    /**
     * Return Guide Quest workbook sheets in dependency order.
     *
     * @return array
     */
    public function sheets(): array
    {
        return [
            0 => new GuideQuestsSheet,
            1 => new GuideQuestWalkthroughStepsSheet,
        ];
    }

    /**
     * Register the listener that reports a game wide change once every sheet has been imported.
     *
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterImport::class => fn () => GameProgressionChanged::dispatch(),
        ];
    }
}
