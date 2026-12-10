<?php

namespace Tests\Traits;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

trait CreateGuideQuestsWorkbookFile
{
    private const GUIDE_QUESTS_WORKBOOK_HEADERS = [
        'name', 'instructions', 'xp_reward', 'required_skill', 'required_secondary_skill', 'required_passive_skill',
        'required_faction_id', 'required_quest_item_id', 'secondary_quest_item_id', 'required_quest_id',
        'required_game_map_id', 'required_kingdom_building_id', 'be_on_game_map', 'parent_id',
    ];

    /**
     * Build a real, on-disk Guide Quests import workbook with the given rows and an empty walkthrough steps sheet.
     *
     * @param array $rowsByHeaderName
     * @return string
     */
    public function createGuideQuestsWorkbookFile(array $rowsByHeaderName): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Guide Quests');
        $sheet->fromArray([
            self::GUIDE_QUESTS_WORKBOOK_HEADERS,
            ...array_map(
                fn (array $row): array => array_map(fn (string $header): mixed => $row[$header] ?? null, self::GUIDE_QUESTS_WORKBOOK_HEADERS),
                $rowsByHeaderName,
            ),
        ]);
        $spreadsheet->createSheet();

        $path = tempnam(sys_get_temp_dir(), 'guide_quests_import').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
