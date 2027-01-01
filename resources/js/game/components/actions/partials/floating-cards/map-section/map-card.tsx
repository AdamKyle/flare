import { isNil } from 'lodash';
import React, { ReactNode, useEffect, useState } from 'react';

import { MapCardScreen } from './enums/map-card-screen';
import { useDirectionallyMoveCharacter } from './hooks/use-directionally-move-character';
import { useFetchMovementTimeoutData } from './hooks/use-fetch-movement-timeout-data';
import { useManageConjureButtonState } from './hooks/use-manage-conjure-button-state';
import { useManageMapMovementErrorState } from './hooks/use-manage-map-movement-error-state';
import { useManageMapSectionVisibility } from './hooks/use-manage-map-section-visibility';
import { useManagePlayerKingdomManagementVisibility } from './hooks/use-manage-player-kingdom-management-visibility';
import { useManageSetSailButtonState } from './hooks/use-manage-set-sail-button-state';
import { useManageViewLocationState } from './hooks/use-manage-view-location-state';
import { useMapFactionScreenNavigation } from './hooks/use-map-faction-screen-navigation';
import MapCardScreenContent from './map-card-screen-content';
import MapCardTabs from './map-card-tabs';
import { MapMovementTypes } from './map-movement-types/map-movement-types';
import MapTabContent from './map-tab-content';
import { resolveMapCardScreenTitle } from './utils/resolve-map-card-screen-title';
import ScreenTransition from '../../../../../reusable-components/screen-transition/screen-transition';
import { useFactionLoyaltyContext } from '../../../../factions/hooks/use-faction-loyalty-context';
import { GuideTargets } from '../../../../guide-quests/walkthrough/registry/guide-targets';
import { CharacterPosition } from '../../../../map-section/api/hooks/definitions/base-map-api-definition';
import { useExitGemWorld } from '../../../../map-section/api/hooks/use-exit-gem-world';
import { useFetchMapPopulation } from '../../../../map-section/api/hooks/use-fetch-map-population';
import { useGemWorldContext } from '../../../../map-section/api/hooks/use-gem-world-context';
import { useEmitCharacterPosition } from '../../../../map-section/hooks/use-emit-character-position';
import { useOpenAllActiveGemScrollsSidePeek } from '../../../../map-section/hooks/use-open-all-active-gem-scrolls-side-peek';
import { useOpenConjureSidePeek } from '../../../../map-section/hooks/use-open-conjure-side-peek';
import { useOpenGemProgressHistorySidePeek } from '../../../../map-section/hooks/use-open-gem-progress-history-side-peek';
import { useOpenGemWorldIntroductionSidePeek } from '../../../../map-section/hooks/use-open-gem-world-introduction-side-peek';
import { useOpenGemWorldSidePeek } from '../../../../map-section/hooks/use-open-gem-world-side-peek';
import { useOpenLocationInfoSidePeek } from '../../../../map-section/hooks/use-open-location-info-side-peek';
import { useOpenMapPlayersSidePeek } from '../../../../map-section/hooks/use-open-map-players-side-peek';
import { useOpenSetSailSidePeek } from '../../../../map-section/hooks/use-open-set-sail-side-peek';
import { UseOpenTeleportSidePeek } from '../../../../map-section/hooks/use-open-teleport-side-peek';
import { UseOpenTraverseSidePeek } from '../../../../map-section/hooks/use-open-traverse-side-peek';
import { useEmitMapRefresh } from '../../../../side-peeks/map-actions/traverse/hooks/use-emit-map-refresh';
import FloatingCard from '../../../components/icon-section/floating-card';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

const MapCard = () => {
  const [characterMapPosition, setCharacterMapPosition] =
    useState<CharacterPosition>({
      x_position: 0,
      y_position: 0,
    });

  const { closeMapCard } = useManageMapSectionVisibility();
  const { moveCharacterDirectionally } = useDirectionallyMoveCharacter();
  const {
    canMove: canMoveFromTimeout,
    showTimerBar,
    lengthOfTime,
  } = useFetchMovementTimeoutData();
  const { isSetSailEnabled } = useManageSetSailButtonState();
  const { isConjureEnabled: isConjureEnabledFromState } =
    useManageConjureButtonState();
  const { gameData } = useGameData();
  const isCharacterDead = gameData?.character?.is_dead ?? false;
  const canMove = canMoveFromTimeout && !isCharacterDead;
  const isConjureEnabled = isConjureEnabledFromState && !isCharacterDead;
  const { openTeleport } = UseOpenTeleportSidePeek();
  const { errorMessage, resetErrorMessage } = useManageMapMovementErrorState();
  const { characterPosition } = useEmitCharacterPosition();
  const { isViewLocationEnabled, locationData } = useManageViewLocationState();
  const { openLocationDetails } = useOpenLocationInfoSidePeek({
    characterData: gameData?.character,
  });
  const { openPlayerKingdoms } = useManagePlayerKingdomManagementVisibility();
  const { openTraverse } = UseOpenTraverseSidePeek();
  const { openSetSail } = useOpenSetSailSidePeek();
  const { openConjure } = useOpenConjureSidePeek();
  const { openGemWorld } = useOpenGemWorldSidePeek();
  const { openGemWorldIntroduction } = useOpenGemWorldIntroductionSidePeek();
  const { openGemProgressHistory } = useOpenGemProgressHistorySidePeek();
  const { openAllActiveGemScrolls } = useOpenAllActiveGemScrollsSidePeek();
  const { openMapPlayers } = useOpenMapPlayersSidePeek();
  const { emitShouldRefreshMap } = useEmitMapRefresh();
  const { info: factionLoyaltyInfo } = useFactionLoyaltyContext();

  const factionScreenNavigation = useMapFactionScreenNavigation({
    pledged_faction_id: gameData?.character?.pledged_to_faction_id ?? null,
  });
  const {
    active_screen: activeScreen,
    selected_faction: selectedFaction,
    selected_npc_id: selectedNpcId,
  } = factionScreenNavigation;

  const characterData = gameData?.character ?? null;
  const characterId = gameData?.character?.id ?? 0;
  const activeAutomation = gameData?.character?.active_automation ?? null;
  const automationRestrictions =
    gameData?.character?.automation_restrictions ?? null;
  const isTeleportRestricted = Boolean(automationRestrictions?.teleport);
  const isSetSailRestricted = Boolean(automationRestrictions?.set_sail);
  const isTraverseRestricted = Boolean(automationRestrictions?.traverse);
  const hasMovementRestriction =
    isTeleportRestricted || isSetSailRestricted || isTraverseRestricted;
  const movementRestrictionNotice =
    hasMovementRestriction && activeAutomation !== null
      ? `You are busy with ${activeAutomation.name} automation, so Teleport, Set Sail and Traverse are off until it ends.`
      : null;
  const selectedNpc =
    factionLoyaltyInfo?.faction_loyalty.faction_loyalty_npcs.find(
      (factionLoyaltyNpc) => factionLoyaltyNpc.id === selectedNpcId
    ) ?? null;
  const gemWorldGameMapId = gameData?.character?.game_map_id ?? 0;
  const gemWorldIntroductionAcknowledgedAt =
    gameData?.character?.gem_world_introduction_acknowledged_at ?? null;

  const {
    data: gemWorldStatus,
    loading: gemWorldContextLoading,
    error: gemWorldContextError,
  } = useGemWorldContext({
    character_id: characterId,
    game_map_id: gemWorldGameMapId,
    x: characterPosition.x,
    y: characterPosition.y,
  });
  const {
    loading: exitingGemWorld,
    error: exitGemWorldError,
    action: exitGemWorld,
  } = useExitGemWorld(characterId);
  const {
    data: mapPopulation,
    loading: mapPopulationLoading,
    error: mapPopulationError,
  } = useFetchMapPopulation(gemWorldGameMapId);

  useEffect(() => {
    if (activeScreen === MapCardScreen.MAP) {
      return;
    }

    window.scrollTo({
      top: 0,
      left: 0,
      behavior: 'auto',
    });
  }, [activeScreen]);

  useEffect(() => {
    if (characterPosition.x === 0 || characterPosition.y === 0) {
      return;
    }

    setCharacterMapPosition({
      x_position: characterPosition.x,
      y_position: characterPosition.y,
    });
  }, [characterPosition]);

  const handleViewLocationDetails = (): void => {
    if (isNil(locationData)) {
      return;
    }

    openLocationDetails(
      locationData.location_id,
      locationData.location_name,
      characterPosition.x,
      characterPosition.y
    );
  };

  const handleOpenGemWorldEntrySidePeek = (): void => {
    const entry = gemWorldStatus?.entry;

    if (isNil(entry)) {
      return;
    }

    if (isNil(gemWorldIntroductionAcknowledgedAt)) {
      openGemWorldIntroduction(characterId, entry.context, true);

      return;
    }

    openGemWorld(characterId, entry.context, true);
  };

  const handleViewCurrentGemEffects = (): void => {
    const currentContext = gemWorldStatus?.current_context;

    if (isNil(currentContext)) {
      return;
    }

    openGemWorld(characterId, currentContext, false);
  };

  const handleExitGemWorld = async (): Promise<void> => {
    const exited = await exitGemWorld();

    if (!exited) {
      return;
    }

    emitShouldRefreshMap(true);
  };

  const handleOpenGemProgressHistorySidePeek = (): void => {
    openGemProgressHistory(characterId);
  };

  const handleOpenAllActiveGemScrollsSidePeek = (): void => {
    openAllActiveGemScrolls(characterId);
  };

  const isSetSailDisabled =
    !isSetSailEnabled || !canMove || isSetSailRestricted;
  const isTeleportDisabled = !canMove || isTeleportRestricted;
  const isTraverseDisabled = !canMove || isTraverseRestricted;
  const insideGemWorld = gemWorldStatus?.inside_gem_world ?? false;
  const mapPopulationErrorMessage =
    mapPopulation === null ? (mapPopulationError?.message ?? null) : null;

  if (isNil(characterData)) {
    return (
      <FloatingCard title={'Error Loading Data'} close_action={closeMapCard}>
        <GameDataError />
      </FloatingCard>
    );
  }

  const handleOpenMapPlayersSidePeek = (): void => {
    openMapPlayers(characterPosition);
  };

  const handleMove = (amount: number, direction: MapMovementTypes): void => {
    moveCharacterDirectionally(amount, direction);
  };

  const handleTeleport = (): void => {
    openTeleport(characterData, characterPosition.x, characterPosition.y);
  };

  const handleSetSail = (): void => {
    openSetSail(characterData);
  };

  const handleTraverse = (): void => {
    openTraverse(characterData);
  };

  const handleConjure = (): void => {
    openConjure(characterData);
  };

  const handleExitGemWorldClick = (): void => {
    void handleExitGemWorld();
  };

  const mapTabContentProps = {
    character_map_position: characterMapPosition,
    can_move: canMove,
    show_timer_bar: showTimerBar,
    length_of_time: lengthOfTime,
    error_message: errorMessage,
    on_close_alert: resetErrorMessage,
    on_move: handleMove,
    is_teleport_disabled: isTeleportDisabled,
    on_teleport: handleTeleport,
    is_set_sail_disabled: isSetSailDisabled,
    on_set_sail: handleSetSail,
    is_traverse_disabled: isTraverseDisabled,
    on_traverse: handleTraverse,
    movement_restriction_notice: movementRestrictionNotice,
    is_conjure_enabled: isConjureEnabled,
    on_conjure: handleConjure,
    is_view_location_enabled: isViewLocationEnabled && !isCharacterDead,
    on_view_location: handleViewLocationDetails,
    is_kingdoms_enabled: !isCharacterDead,
    on_open_kingdoms: openPlayerKingdoms,
    on_open_factions: factionScreenNavigation.open_factions,
    is_character_dead: isCharacterDead,
    map_population_badge_props: {
      map_name: characterData.map_name,
      online_count: mapPopulation?.counts[characterData.game_map_id] ?? 0,
      loading: mapPopulationLoading,
      error_message: mapPopulationErrorMessage,
      on_open_map_players: handleOpenMapPlayersSidePeek,
    },
    gem_world_actions_props: {
      status: gemWorldStatus,
      loading: gemWorldContextLoading,
      context_error: gemWorldContextError,
      can_move: canMove,
      exiting: exitingGemWorld,
      exit_error: exitGemWorldError,
      on_enter: handleOpenGemWorldEntrySidePeek,
      on_view_effects: handleViewCurrentGemEffects,
      on_exit: handleExitGemWorldClick,
      on_open_gem_progress_history: handleOpenGemProgressHistorySidePeek,
      on_open_all_active_gem_scrolls: handleOpenAllActiveGemScrollsSidePeek,
    },
  };

  const renderMapScreen = (): ReactNode => {
    if (insideGemWorld) {
      return (
        <MapCardTabs
          character_id={characterId}
          map_tab_content_props={mapTabContentProps}
        />
      );
    }

    return <MapTabContent {...mapTabContentProps} />;
  };

  const screenTitle = resolveMapCardScreenTitle({
    active_screen: activeScreen,
    map_name: characterData.map_name,
    selected_faction_map_name: selectedFaction?.map_name ?? null,
    selected_npc_real_name: selectedNpc?.npc.real_name ?? null,
  });
  const backAction =
    activeScreen === MapCardScreen.MAP
      ? undefined
      : factionScreenNavigation.go_back;

  return (
    <FloatingCard
      title={screenTitle}
      close_action={closeMapCard}
      close_button_data_guide_target={GuideTargets.MAP_CLOSE}
      back_action={backAction}
    >
      <ScreenTransition
        screenKey={activeScreen}
        label={`${screenTitle} screen`}
      >
        <MapCardScreenContent
          active_screen={activeScreen}
          character_id={characterId}
          selected_faction={selectedFaction}
          selected_npc_id={selectedNpcId}
          map_content={renderMapScreen()}
          on_open_faction={factionScreenNavigation.open_faction}
          on_faction_updated={factionScreenNavigation.update_selected_faction}
          on_open_faction_loyalty={factionScreenNavigation.open_faction_loyalty}
          on_open_npc={factionScreenNavigation.open_npc}
        />
      </ScreenTransition>
    </FloatingCard>
  );
};

export default MapCard;
