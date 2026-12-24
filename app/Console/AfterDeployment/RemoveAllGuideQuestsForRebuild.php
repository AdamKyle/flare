<?php

namespace App\Console\AfterDeployment;

use App\Flare\Models\CharacterBattleRewardRequest;
use App\Flare\Models\CharacterGuideQuestProgress;
use App\Flare\Models\GuideQuest;
use App\Flare\Models\GuideQuestWalkthroughStep;
use App\Flare\Models\QuestsCompleted;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class RemoveAllGuideQuestsForRebuild extends Command
{
    protected $signature = 'guide-quest-rebuild:remove-all-guide-quests';

    protected $description = 'Empties every Guide Quest table and record and restarts their ids, while preserving ordinary Quest completions.';

    /**
     * Empty every Guide Quest table and record, restarting their ids, while keeping ordinary Quest completions.
     *
     * @return int
     */
    public function handle(): int
    {
        $rewardRequestsDeleted = CharacterBattleRewardRequest::where('source_type', BattleRewardRequestSourceType::GUIDE_QUEST)->delete();
        $completionsDeleted = QuestsCompleted::whereNotNull('guide_quest_id')->delete();
        $progressCleared = CharacterGuideQuestProgress::count();
        $stepsCleared = GuideQuestWalkthroughStep::count();
        $guideQuestsCleared = GuideQuest::count();

        $this->truncateGuideQuestTables();

        $this->line('Guide Quest battle reward requests deleted: '.$rewardRequestsDeleted);
        $this->line('Guide Quest completion rows deleted: '.$completionsDeleted);
        $this->line('Character Guide Quest walkthrough progress cleared: '.$progressCleared);
        $this->line('Guide Quest walkthrough steps cleared: '.$stepsCleared);
        $this->line('Guide Quests cleared: '.$guideQuestsCleared);
        $this->line('Guide Quest rebuild cleanup complete.');

        return self::SUCCESS;
    }

    /**
     * Empty the Character Guide Quest progress, walkthrough step and Guide Quest tables together so their ids restart at 1.
     *
     * @return void
     */
    private function truncateGuideQuestTables(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            CharacterGuideQuestProgress::truncate();
            GuideQuestWalkthroughStep::truncate();
            GuideQuest::truncate();
        });
    }
}
