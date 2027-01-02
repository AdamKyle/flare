<?php

namespace App\Providers;

use App\Console\AfterDeployment\AddBatchCraftingSetToPlayers;
use App\Console\AfterDeployment\AddHolyStacksToItems;
use App\Console\AfterDeployment\AssignNewNpcsToFactionLoyalty;
use App\Console\AfterDeployment\BackfillCompletedPanelDismissals;
use App\Console\AfterDeployment\CleanDanglingCharacterData;
use App\Console\AfterDeployment\CleanDuplicateQuestInventorySlots;
use App\Console\AfterDeployment\CreateGemWorlds;
use App\Console\AfterDeployment\CreateMonsterCache;
use App\Console\AfterDeployment\FlagUsersWithMissingCharacterInventories;
use App\Console\AfterDeployment\MoveAlchemyAndGemsToBags;
use App\Console\AfterDeployment\RemoveAllGemsForRebuild;
use App\Console\AfterDeployment\RemoveAllGuideQuestsForRebuild;
use App\Console\AfterDeployment\RemoveRacialStatBonuses;
use App\Console\AfterDeployment\RepairQuestFeatureRewards;
use App\Console\AfterDeployment\RepairStuckExplorationLogs;
use App\Console\AfterDeployment\ResetLoginStatistics;
use App\Console\AfterDeployment\ResumeInterruptedRewardProcessing;
use App\Console\DevelopmentCommands\AnonymiseDevelopmentDatabase;
use App\Console\DevelopmentCommands\AssignTopEndGearToPlayer;
use App\Console\DevelopmentCommands\CompleteGuideQuestForCharacter;
use App\Console\DevelopmentCommands\CreateCharacter;
use App\Console\DevelopmentCommands\CreateTestCharacters;
use App\Console\DevelopmentCommands\FastForwardBatchCrafting;
use App\Console\DevelopmentCommands\GivePlayerAncenstorItem;
use App\Console\DevelopmentCommands\GivePlayerDelveLocationQuestItems;
use App\Console\DevelopmentCommands\GivePlayerUniqueItem;
use App\Console\DevelopmentCommands\LevelCharacter;
use App\Console\DevelopmentCommands\ManageEventsForDevelopment;
use App\Console\DevelopmentCommands\ManageKingdomResources;
use App\Console\DevelopmentCommands\MaxOutCharacter;
use App\Console\DevelopmentCommands\MaxOutCharactersPassiveSkills;
use App\Console\DevelopmentCommands\ReincarnateCharacter;
use App\Console\DevelopmentCommands\SetCharacterFaction;
use App\Console\DevelopmentCommands\SetCharacterSkill;
use App\Console\DevelopmentCommands\TestExploration;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register the after-deployment and development console commands.
     *
     * @return void
     */
    public function register(): void
    {
        $this->commands([
            AddBatchCraftingSetToPlayers::class,
            AddHolyStacksToItems::class,
            BackfillCompletedPanelDismissals::class,
            AssignNewNpcsToFactionLoyalty::class,
            CleanDanglingCharacterData::class,
            CleanDuplicateQuestInventorySlots::class,
            CreateMonsterCache::class,
            MoveAlchemyAndGemsToBags::class,
            RepairQuestFeatureRewards::class,
            RepairStuckExplorationLogs::class,
            ResumeInterruptedRewardProcessing::class,
            FlagUsersWithMissingCharacterInventories::class,
            RemoveRacialStatBonuses::class,
            RemoveAllGemsForRebuild::class,
            RemoveAllGuideQuestsForRebuild::class,
            CreateGemWorlds::class,
            ResetLoginStatistics::class,

            AnonymiseDevelopmentDatabase::class,
            CreateCharacter::class,
            CreateTestCharacters::class,
            MaxOutCharacter::class,
            LevelCharacter::class,
            AssignTopEndGearToPlayer::class,
            ReincarnateCharacter::class,
            GivePlayerUniqueItem::class,
            GivePlayerAncenstorItem::class,
            TestExploration::class,
            CompleteGuideQuestForCharacter::class,
            MaxOutCharactersPassiveSkills::class,
            ManageEventsForDevelopment::class,
            ManageKingdomResources::class,
            GivePlayerDelveLocationQuestItems::class,
            SetCharacterFaction::class,
            SetCharacterSkill::class,
            FastForwardBatchCrafting::class,
        ]);
    }

    /**
     * Register the core Blade component namespace, local mail routing and the JSON attachment response macro.
     *
     * @return void
     */
    public function boot(): void
    {
        Blade::componentNamespace('App\\View\\Components', 'core');

        if ($this->app->environment('local')) {
            Mail::alwaysTo(env('DEFAULT_LOCAL_EMAIL'));
        }

        Response::macro('attachment', function ($content, $fileName) {

            $headers = [
                'Content-type' => 'text/json',
                'Content-Disposition' => 'attachment; filename='.$fileName.'.json',
            ];

            return Response::make($content, 200, $headers);
        });
    }
}
