<?php

namespace App\Game\BattleRewardProcessing\Handlers;

use App\Flare\Models\User;
use App\Game\Messages\Types\ClassRanksMessageTypes;
use App\Game\Messages\Types\CurrenciesMessageTypes;
use Facades\App\Flare\Services\UserOnlineService;
use Facades\App\Game\Messages\Handlers\ServerMessageHandler;

class BattleMessageHandler
{
    /**
     * Send the exploration XP total to an online user who has that message turned on.
     *
     * @param User $user
     * @param int $numberOfCreatures
     * @param int $totalXp
     * @return void
     */
    public function handleMessageForExplorationXp(User $user, int $numberOfCreatures, int $totalXp): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        if (! $user->show_xp_for_exploration) {
            return;
        }

        $message = 'You slaughtered: '.number_format($numberOfCreatures).' creatures and gained a total of: '.number_format($totalXp).' XP.';

        ServerMessageHandler::sendBasicMessage($user, $message);
    }

    /**
     * Send the XP gained and the new XP total to an online user who has that message turned on.
     *
     * @param User $user
     * @param int $xpGiven
     * @param int $currentXp
     * @return void
     */
    public function handleXPMessage(User $user, int $xpGiven, int $currentXp): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        if (! $user->show_xp_per_kill) {
            return;
        }

        $message = 'You gained: '.number_format($xpGiven).' XP and now you have: '.number_format($currentXp);

        ServerMessageHandler::sendBasicMessage($user, $message);
    }

    /**
     * Send the XP rewarded for a new faction loyalty fame level to an online user who has that message turned on.
     *
     * @param User $user
     * @param int $totalXp
     * @param int $newFameLevel
     * @param string $npcName
     * @return void
     */
    public function handleFactionLoyaltyXp(User $user, int $totalXp, int $newFameLevel, string $npcName): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        if (! $user->show_faction_loyalty_xp_gain) {
            return;
        }

        $message = 'For gaining a new fame level ('.$newFameLevel.') for helping: '.$npcName.' with their tasks you were rewarded with: '.number_format($totalXp).' XP.';

        ServerMessageHandler::sendBasicMessage($user, $message);
    }

    /**
     * Send the faction points gained, and the points still needed when any are, to an online user who has that message turned on.
     *
     * @param User $user
     * @param int $numberOfPointsToGain
     * @param int $currentPoints
     * @param int $maxPointsNeeded
     * @return void
     */
    public function handleFactionPointGain(User $user, int $numberOfPointsToGain, int $currentPoints, int $maxPointsNeeded): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        if (! $user->show_faction_point_message) {
            return;
        }

        $message = 'You gained: '.number_format($numberOfPointsToGain).' Faction Points, which puts you at: '.number_format($currentPoints).' points.';

        $neededPoints = $maxPointsNeeded - $currentPoints;

        if ($neededPoints > 0) {
            $message .= ' You need: '.number_format($neededPoints).' more points to gain a new level!';
        }

        ServerMessageHandler::sendBasicMessage($user, $message);
    }

    /**
     * Send a currency gain to an online user who has that currency's per-kill message turned on.
     *
     * @param User $user
     * @param CurrenciesMessageTypes $currencyType
     * @param int $currencyGain
     * @param int $newTotal
     * @return void
     */
    public function handleCurrencyGainMessage(User $user, CurrenciesMessageTypes $currencyType, int $currencyGain, int $newTotal): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        $showMessageFlags = [
            CurrenciesMessageTypes::GOLD->value => $user->show_gold_per_kill,
            CurrenciesMessageTypes::GOLD_DUST->value => $user->show_gold_dust_per_kill,
            CurrenciesMessageTypes::SHARDS->value => $user->show_shards_per_kill,
            CurrenciesMessageTypes::COPPER_COINS->value => $user->show_copper_coins_per_kill,
        ];

        if (! $showMessageFlags[$currencyType->value]) {
            return;
        }

        ServerMessageHandler::handleMessageWithNewValue(
            $user,
            $currencyType,
            number_format($currencyGain),
            number_format($newTotal),
        );
    }

    /**
     * Send the XP a class rank, weapon mastery or class special gained to an online user who has that message turned on.
     *
     * @param User $user
     * @param ClassRanksMessageTypes $classRanksMessageTypes
     * @param string $className
     * @param int $xpGiven
     * @param int $currentXp
     * @param string|null $weaponMastery
     * @param string|null $classSpecial
     * @return void
     */
    public function handleClassRankMessage(User $user, ClassRanksMessageTypes $classRanksMessageTypes, string $className, int $xpGiven, int $currentXp, ?string $weaponMastery = null, ?string $classSpecial = null): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        $showMessageFlags = [
            ClassRanksMessageTypes::XP_FOR_CLASS_MASTERIES->value => $user->show_xp_for_class_masteries,
            ClassRanksMessageTypes::XP_FOR_CLASS_RANKS->value => $user->show_xp_for_class_ranks,
            ClassRanksMessageTypes::XP_FOR_EQUIPPED_CLASS_SPECIALS->value => $user->show_xp_for_equipped_class_specials,
        ];

        if (! $showMessageFlags[$classRanksMessageTypes->getValue()]) {
            return;
        }

        $messages = [
            ClassRanksMessageTypes::XP_FOR_CLASS_MASTERIES->value => 'Your class: '.$className.' has gained experience in a weapon mastery: '.$weaponMastery.' of: '.number_format($xpGiven).' XP and now has a total of: '.number_format($currentXp).' XP.',
            ClassRanksMessageTypes::XP_FOR_CLASS_RANKS->value => 'Your class rank: '.$className.' has gained experience of: '.number_format($xpGiven).' XP and now has a total of: '.number_format($currentXp).' XP.',
            ClassRanksMessageTypes::XP_FOR_EQUIPPED_CLASS_SPECIALS->value => 'Your class rank: '.$className.' has gained experience in a specialty you have equipped: '.$classSpecial.' of: '.number_format($xpGiven).' XP and now has a total of: '.number_format($currentXp).' XP.',
        ];

        $message = $messages[$classRanksMessageTypes->getValue()];

        ServerMessageHandler::sendBasicMessage($user, $message);
    }

    /**
     * Send an item skill's new kill count to an online user who has that message turned on.
     *
     * @param User $user
     * @param string $itemName
     * @param string $skillName
     * @param int $currentKillCount
     * @param int $maxKillsNeeded
     * @return void
     */
    public function handleItemKillCountMessage(User $user, string $itemName, string $skillName, int $currentKillCount, int $maxKillsNeeded): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        if (! $user->show_item_skill_kill_count) {
            return;
        }

        $neededKills = $maxKillsNeeded - $currentKillCount;

        $message = 'A item skill: '.$skillName.' Attached to an item: '.$itemName.' has gained one point towards its kill count and is now at: '.number_format($currentKillCount).' points out of: '.number_format($maxKillsNeeded).'. Only: '.number_format($neededKills).' points left to go!';

        ServerMessageHandler::sendBasicMessage($user, $message);
    }

    /**
     * Send the XP a skill gained to an online user who has that message turned on.
     *
     * @param User $user
     * @param string $skillName
     * @param int $xpRewarded
     * @return void
     */
    public function handleSkillXpUpdate(User $user, string $skillName, int $xpRewarded): void
    {
        if (! UserOnlineService::isOnline($user)) {
            return;
        }

        if (! $user->show_skill_xp_per_kill) {
            return;
        }

        $message = 'Your skill: '.$skillName.' has gained: '.number_format($xpRewarded).' XP! Killing is the key to gaining skill experience child! kill more!';

        ServerMessageHandler::sendBasicMessage($user, $message);
    }
}
