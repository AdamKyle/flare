import ApiErrorAlert from 'api-handler/components/api-error-alert';
import { isNil } from 'lodash';
import React, {
  ReactNode,
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';

import { useAttackMonster } from './api/hooks/use-attack-monster';
import MonsterAttackButtons from './components/monster-attack-buttons';
import MonsterFightResultActions from './components/monster-fight-result-actions';
import { useDelveStatus } from './delve/api/hooks/use-delve-status';
import DelveConfiguration from './delve/components/delve-configuration';
import DelveStatusPanel from './delve/components/delve-status-panel';
import { isVisibleDelveStatus } from './delve/utils/is-visible-delve-status';
import { AttackType } from './enums/attack-type';
import { BattleType } from './enums/battle-type';
import MonsterImageProgression from './enums/monster-images';
import { useExplorationStatus } from './exploration/api/hooks/use-exploration-status';
import ExplorationSection from './exploration/components/exploration-section';
import { isExplorationDeathWarningOutput } from './exploration/types/exploration-output-response-definition';
import { useMonsterSectionGuidePreparation } from './hooks/use-monster-section-guide-preparation';
import MonsterExplorationConfiguration from './monster-exploration-configuration';
import MonsterSectionProps from './types/monster-section-props';
import { getImageTierByIndex } from './util/monster-image-tier';
import { resolveExplorationSetupGuideBlocker } from './utils/resolve-exploration-setup-guide-blocker';
import FactionLoyaltyAutomationStatus from '../../../factions/components/faction-loyalty-automation-status';
import { useFactionLoyaltyContext } from '../../../factions/hooks/use-faction-loyalty-context';
import { GuideWalkthroughInteractionSignal } from '../../../guide-quests/walkthrough/enums/guide-walkthrough-interaction-signal';
import { useGuideTarget } from '../../../guide-quests/walkthrough/hooks/use-guide-target';
import { useGuideWalkthrough } from '../../../guide-quests/walkthrough/hooks/use-guide-walkthrough';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import AttackCooldownTimer from '../../components/fight-section/attack-cooldown-timer';
import AttackMessages from '../../components/fight-section/attack-messages';
import CharacterCombatStatus from '../../components/fight-section/character-combat-status';
import CharacterDeadAction from '../../components/fight-section/character-dead-action';
import { HealthBarType } from '../../components/fight-section/enums/health-bar-type';
import HealthBar from '../../components/fight-section/health-bar';
import HealthBarContainer from '../../components/fight-section/health-bar-container';
import MonsterTopSection from '../../components/fight-section/monster-top-section';
import AutomationStatus from '../automation-status/automation-status';
import { AutomationStatusTab } from '../automation-status/enums/automation-status-tab';
import AutomationStatusPanelDefinition from '../automation-status/types/automation-status-panel-definition';
import BatchCraftingStatusPanel from '../floating-cards/crafting-section/sections/batch-crafting/components/batch-crafting-status-panel';
import { useBatchCraftingStatusContext } from '../floating-cards/crafting-section/sections/batch-crafting/hooks/use-batch-crafting-status-context';

import { AutomationType } from 'game-data/api-data-definitions/character/automation-type';
import MonsterDefinition from 'game-data/api-data-definitions/monsters/monster-definition';
import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import InfiniteLoaderRoseDanube from 'ui/infinite-scroll/infinite-loader-rose-danube';

const MonsterSection = ({
  show_monster_stats,
}: MonsterSectionProps): ReactNode => {
  const { gameData, listenForMonsterUpdates } = useGameData();
  const { active_target: activeGuideTarget, completeTargetInteraction } =
    useGuideWalkthrough();
  const {
    loading,
    setRequestData,
    data,
    error,
    disableAttackButtons,
    awaitingAttackCooldownConfirmation,
    acknowledgeAttackCooldown,
    setReinitializeFight,
  } = useAttackMonster();

  const [selectedMonsterId, setSelectedMonsterId] = useState<number | null>(
    null
  );
  const [monsterToFight, setMonsterToFight] = useState<number | null>(null);
  const [lastAttackType, setLastAttackType] = useState<AttackType | null>(null);
  const [showExplorationConfiguration, setShowExplorationConfiguration] =
    useState(false);
  const [showDelveConfiguration, setShowDelveConfiguration] = useState(false);
  const [hasSelectedExplorationMonster, setHasSelectedExplorationMonster] =
    useState(false);
  const initiateFightGuideTarget = useGuideTarget(
    GuideTargets.MANUAL_FIGHT_INITIATE
  );
  const battleMessagesGuideTarget = useGuideTarget(
    GuideTargets.BATTLE_MESSAGES
  );

  const characterId = gameData?.character?.id ?? 0;
  const userId = gameData?.character?.user_id ?? 0;
  const activeAutomation = gameData?.character?.active_automation ?? null;
  const isAtDelveLocation = gameData?.character?.is_at_delve_location ?? false;
  const canSetDelvePack = gameData?.character?.can_set_delve_pack ?? false;

  const {
    data: explorationStatus,
    loading: explorationStatusLoading,
    error: explorationStatusError,
    refetch: refetchExplorationStatus,
  } = useExplorationStatus(characterId);

  const {
    status: delveStatus,
    live_update_count: delveLiveUpdateCount,
    refetch: refetchDelveStatus,
  } = useDelveStatus({ character_id: characterId, user_id: userId });

  const {
    status: batchCraftingStatus,
    live_update_count: batchCraftingLiveUpdateCount,
  } = useBatchCraftingStatusContext();

  const { live_update_count: factionLoyaltyLiveUpdateCount } =
    useFactionLoyaltyContext();

  const hasExplorationOutput =
    !isNil(explorationStatus) && !isNil(explorationStatus.type);
  const hasActiveExplorationAutomationWithoutOutput =
    !explorationStatusLoading &&
    !hasExplorationOutput &&
    activeAutomation?.type === AutomationType.EXPLORING;
  const showFullExplorationPanel =
    hasExplorationOutput || hasActiveExplorationAutomationWithoutOutput;
  const isExplorationDeathWarning =
    explorationStatus?.type === 'warning' &&
    explorationStatus.output !== null &&
    isExplorationDeathWarningOutput(explorationStatus.output);

  const visibleDelveStatus = isVisibleDelveStatus(delveStatus)
    ? delveStatus
    : null;
  const activeFactionLoyaltyAutomation =
    activeAutomation?.type === AutomationType.FACTION_LOYALTY
      ? activeAutomation
      : null;
  const isBatchCraftingVisible =
    !isNil(batchCraftingStatus) &&
    (batchCraftingStatus.active || batchCraftingStatus.is_visible);
  const explorationSetupGuideBlocker = resolveExplorationSetupGuideBlocker({
    active_automation_name: activeAutomation?.name ?? null,
    is_exploration_panel_visible: showFullExplorationPanel,
    is_delve_panel_visible: visibleDelveStatus !== null,
    is_at_delve_location: isAtDelveLocation,
  });

  const explorationRegionRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (hasExplorationOutput && showExplorationConfiguration) {
      setShowExplorationConfiguration(false);
    }
  }, [hasExplorationOutput, showExplorationConfiguration]);

  useEffect(() => {
    if (visibleDelveStatus !== null && showDelveConfiguration) {
      setShowDelveConfiguration(false);
    }
  }, [visibleDelveStatus, showDelveConfiguration]);

  useEffect(() => {
    if (showFullExplorationPanel) {
      explorationRegionRef.current?.focus({ preventScroll: true });
    }
  }, [showFullExplorationPanel]);

  const monsters = useMemo(
    () => (Array.isArray(gameData?.monsters) ? gameData.monsters : []),
    [gameData?.monsters]
  );

  const isCharacterDead = gameData?.character?.is_dead ?? false;
  const attackCooldownSeconds = gameData?.character?.can_attack_again_at ?? 0;
  const isOnAttackCooldown = !isCharacterDead && attackCooldownSeconds > 0;

  // Clears the handoff lock regardless of whether the cooldown websocket or
  // the fight-ending HTTP response is observed first.
  useEffect(() => {
    if (attackCooldownSeconds > 0 && awaitingAttackCooldownConfirmation) {
      acknowledgeAttackCooldown();
    }
  }, [
    attackCooldownSeconds,
    awaitingAttackCooldownConfirmation,
    acknowledgeAttackCooldown,
  ]);

  const isFightCooldownActive =
    isOnAttackCooldown || awaitingAttackCooldownConfirmation;

  const matchedMonsterIndex = monsters.findIndex(
    (monster) => monster.id === selectedMonsterId
  );
  const currentIndex = matchedMonsterIndex === -1 ? 0 : matchedMonsterIndex;
  const selectedMonster: MonsterDefinition | undefined = monsters[currentIndex];
  const monsterName = selectedMonster ? selectedMonster.name : null;
  const monsterDisplayName = monsterName || 'Unknown';
  const characterDisplayName = gameData?.character?.name || 'Unknown';

  const currentMonsterHealth = data?.health.current_monster_health || 0;
  const maxMonsterHealth = data?.health.max_monster_health || 0;
  const currentCharacterHealth = data?.health.current_character_health || 0;
  const maxCharacterHealth = data?.health.max_character_health || 0;
  const attackMessages = data?.attack_messages || [];
  const isFightInProgress =
    data !== null && currentCharacterHealth > 0 && currentMonsterHealth > 0;
  const hasWonFight =
    data !== null && currentMonsterHealth <= 0 && currentCharacterHealth > 0;
  const isAttackDisabled = disableAttackButtons || isFightCooldownActive;
  const canSwitchFightOnSelection =
    monsterToFight !== null && !isCharacterDead && !isFightCooldownActive;

  const monsterSelectionGuideTarget = showExplorationConfiguration
    ? GuideTargets.EXPLORATION_MONSTER
    : undefined;
  const isMonsterSelectionGuideComplete =
    showExplorationConfiguration && hasSelectedExplorationMonster;

  useEffect(() => {
    if (monsters.length === 0) {
      if (selectedMonsterId !== null) {
        setSelectedMonsterId(null);
      }

      return;
    }

    const stillExists = monsters.some(
      (monster) => monster.id === selectedMonsterId
    );

    if (stillExists) {
      return;
    }

    setSelectedMonsterId(monsters[0].id);
  }, [monsters, selectedMonsterId]);

  useEffect(() => {
    listenForMonsterUpdates();
  }, [listenForMonsterUpdates]);

  const initiateFightWith = (monsterId: number) => {
    if (!gameData?.character) {
      return;
    }

    setMonsterToFight(monsterId);
    setLastAttackType(null);

    setRequestData({
      character_id: gameData.character.id,
      monster_id: monsterId,
      attack_type: AttackType.ATTACK,
      battle_type: BattleType.INITIATE,
    });
  };

  const handleInitiateFight = () => {
    if (!selectedMonster) {
      return;
    }

    initiateFightWith(selectedMonster.id);
  };

  const handleFightAgain = () => {
    handleInitiateFight();
    setReinitializeFight((prev) => !prev);
  };

  const handleMonsterSelected = (index: number) => {
    const monster = monsters[index];

    if (!monster) {
      return;
    }

    setSelectedMonsterId(monster.id);
    setHasSelectedExplorationMonster(true);
    completeTargetInteraction(
      GuideTargets.EXPLORATION_MONSTER,
      GuideWalkthroughInteractionSignal.SELECTED
    );

    if (canSwitchFightOnSelection) {
      initiateFightWith(monster.id);

      return;
    }

    setMonsterToFight(null);
  };

  const handleAttackMonster = (attackType: AttackType) => {
    if (!selectedMonster || !gameData?.character) {
      return;
    }

    setLastAttackType(attackType);
    setRequestData({
      character_id: gameData.character.id,
      monster_id: selectedMonster.id,
      attack_type: attackType,
      battle_type: BattleType.ATTACK,
    });
  };

  const handleCloseExplorationConfiguration = useCallback(() => {
    setShowExplorationConfiguration(false);
  }, []);

  const handleCloseDelveConfiguration = useCallback(() => {
    setShowDelveConfiguration(false);
  }, []);

  const handlePrepareForGuide = useCallback(() => {
    setMonsterToFight(null);
    setLastAttackType(null);
    setShowExplorationConfiguration(false);
    setShowDelveConfiguration(false);
  }, []);

  useMonsterSectionGuidePreparation({
    on_prepare: handlePrepareForGuide,
    exploration_setup_blocker: explorationSetupGuideBlocker,
  });

  if (!gameData) {
    return <GameDataError />;
  }

  if (explorationStatusLoading && isNil(explorationStatus)) {
    return (
      <div role="status" aria-live="polite">
        <InfiniteLoaderRoseDanube />
        <p className="sr-only">Loading Exploration status...</p>
      </div>
    );
  }

  if (
    explorationStatusError &&
    isNil(explorationStatus) &&
    !hasActiveExplorationAutomationWithoutOutput
  ) {
    return (
      <Alert variant={AlertVariant.DANGER}>{explorationStatusError}</Alert>
    );
  }

  const handleSetupExploration = () => {
    setHasSelectedExplorationMonster(
      activeGuideTarget !== GuideTargets.EXPLORATION_OPEN &&
        selectedMonsterId !== null
    );
    setShowExplorationConfiguration(true);
  };

  const handleSetupDelve = () => {
    setShowDelveConfiguration(true);
  };

  const renderAutomationSetupButton = (): ReactNode => {
    if (isAtDelveLocation) {
      return (
        <Button
          on_click={handleSetupDelve}
          label="Start Delve"
          variant={ButtonVariant.SUCCESS}
          additional_css="block mx-auto w-48 mt-4"
        />
      );
    }

    return (
      <Button
        on_click={handleSetupExploration}
        label="Setup Exploration"
        variant={ButtonVariant.SUCCESS}
        additional_css="block mx-auto w-48 mt-4"
        data_guide_target={GuideTargets.EXPLORATION_OPEN}
      />
    );
  };

  const getMonsterImage = () => {
    if (monsters.length === 0) {
      return MonsterImageProgression[0];
    }

    const tierIndex = getImageTierByIndex(
      currentIndex,
      monsters.length,
      MonsterImageProgression.length
    );

    return MonsterImageProgression[tierIndex];
  };

  const handleClearBattleResults = () => {
    setMonsterToFight(null);
    setLastAttackType(null);
  };

  const renderAttackCooldownTimer = (): ReactNode => {
    if (!isOnAttackCooldown) {
      return null;
    }

    return <AttackCooldownTimer cooldown_seconds={attackCooldownSeconds} />;
  };

  const renderAttackButtons = (): ReactNode => {
    if (!isFightInProgress) {
      return null;
    }

    return (
      <MonsterAttackButtons
        is_disabled={isAttackDisabled}
        last_attack_type={lastAttackType}
        on_attack={handleAttackMonster}
      />
    );
  };

  const renderMonsterFightSection = () => {
    if (isCharacterDead && !isExplorationDeathWarning) {
      return <CharacterDeadAction character_id={characterId} />;
    }

    if (showExplorationConfiguration) {
      return (
        <MonsterExplorationConfiguration
          character_id={characterId}
          selected_monster_id={selectedMonster?.id ?? null}
          active_automation={activeAutomation}
          on_close={handleCloseExplorationConfiguration}
          on_started={refetchExplorationStatus}
        />
      );
    }

    if (showDelveConfiguration) {
      return (
        <DelveConfiguration
          character_id={characterId}
          can_set_pack_size={canSetDelvePack}
          active_automation={activeAutomation}
          on_close={handleCloseDelveConfiguration}
          on_started={refetchDelveStatus}
        />
      );
    }

    if (loading) {
      return <InfiniteLoaderRoseDanube />;
    }

    if (error) {
      return <ApiErrorAlert apiError={error.message} />;
    }

    if (isNil(monsterToFight)) {
      return (
        <div className="my-4 text-center" {...initiateFightGuideTarget}>
          {renderAttackCooldownTimer()}
          <Button
            on_click={handleInitiateFight}
            label="Initiate Fight"
            variant={ButtonVariant.PRIMARY}
            additional_css="block mx-auto w-48"
            disabled={isFightCooldownActive}
          />
          {renderAutomationSetupButton()}
        </div>
      );
    }

    return (
      <>
        <CharacterCombatStatus />
        <HealthBarContainer>
          <HealthBar
            current_health={currentMonsterHealth}
            max_health={maxMonsterHealth}
            name={monsterDisplayName}
            health_bar_type={HealthBarType.ENEMY}
          />
          <HealthBar
            current_health={currentCharacterHealth}
            max_health={maxCharacterHealth}
            name={characterDisplayName}
            health_bar_type={HealthBarType.PLAYER}
          />
        </HealthBarContainer>
        {renderAttackCooldownTimer()}
        {renderAttackButtons()}
        <MonsterFightResultActions
          has_won_fight={hasWonFight}
          is_disabled={isFightCooldownActive}
          on_attack_again={handleFightAgain}
          on_clear={handleClearBattleResults}
        />
        <div {...battleMessagesGuideTarget}>
          <AttackMessages messages={attackMessages} />
        </div>
      </>
    );
  };

  const resolvePrimaryAutomationPanel =
    (): AutomationStatusPanelDefinition | null => {
      if (showFullExplorationPanel) {
        return {
          tab: AutomationStatusTab.EXPLORATION,
          label: 'Exploration',
          live_update_token: gameData.explorationOutput,
          content: (
            <div
              ref={explorationRegionRef}
              tabIndex={-1}
              className="focus:outline-none"
            >
              <ExplorationSection
                character_id={characterId}
                status={explorationStatus}
                on_refetch={refetchExplorationStatus}
              />
            </div>
          ),
        };
      }

      if (visibleDelveStatus !== null) {
        return {
          tab: AutomationStatusTab.DELVE,
          label: 'Delve',
          live_update_token: delveLiveUpdateCount,
          content: (
            <DelveStatusPanel
              character_id={characterId}
              status={visibleDelveStatus}
              on_refetch={refetchDelveStatus}
            />
          ),
        };
      }

      if (activeFactionLoyaltyAutomation !== null) {
        return {
          tab: AutomationStatusTab.FACTION_LOYALTY,
          label: 'Faction Loyalty',
          live_update_token: factionLoyaltyLiveUpdateCount,
          content: (
            <FactionLoyaltyAutomationStatus
              character_id={characterId}
              active_automation={activeFactionLoyaltyAutomation}
            />
          ),
        };
      }

      return null;
    };

  const resolveBatchCraftingPanel = (
    primaryPanel: AutomationStatusPanelDefinition
  ): AutomationStatusPanelDefinition | null => {
    if (!isBatchCraftingVisible) {
      return null;
    }

    if (primaryPanel.tab === AutomationStatusTab.FACTION_LOYALTY) {
      return null;
    }

    return {
      tab: AutomationStatusTab.BATCH_CRAFTING,
      label: 'Batch Crafting',
      live_update_token: batchCraftingLiveUpdateCount,
      content: <BatchCraftingStatusPanel />,
    };
  };

  const primaryAutomationPanel = resolvePrimaryAutomationPanel();

  if (
    primaryAutomationPanel !== null &&
    (!isCharacterDead || isExplorationDeathWarning)
  ) {
    return (
      <AutomationStatus
        primary_panel={primaryAutomationPanel}
        batch_crafting_panel={resolveBatchCraftingPanel(primaryAutomationPanel)}
      />
    );
  }

  return (
    <>
      <div>
        <MonsterTopSection
          img_src={getMonsterImage()}
          total_monsters={monsters.length - 1}
          current_index={currentIndex}
          view_monster_stats={show_monster_stats}
          monster_name={monsterName}
          monsters={monsters}
          select_action={handleMonsterSelected}
          monster_selection_disabled={isAtDelveLocation}
          monster_selection_guide_target={monsterSelectionGuideTarget}
          monster_selection_guide_complete={isMonsterSelectionGuideComplete}
        />
      </div>
      {renderMonsterFightSection()}
    </>
  );
};

export default MonsterSection;
