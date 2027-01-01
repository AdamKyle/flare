import ApiErrorAlert from 'api-handler/components/api-error-alert';
import { isEmpty } from 'lodash';
import React, { ReactNode } from 'react';

import GemWorldActions from './gem-world-actions';
import { MapMovementTypes } from './map-movement-types/map-movement-types';
import MapTabContentProps from './types/map-tab-content-props';
import { GuideTargets } from '../../../../guide-quests/walkthrough/registry/guide-targets';
import Map from '../../../../map-section/map';
import MapPopulationBadge from '../../../../map-section/partials/map-population-badge';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import TimerBar from 'ui/timer-bar/timer-bar';

const MapTabContent = ({
  character_map_position: characterMapPosition,
  can_move: canMove,
  show_timer_bar: showTimerBar,
  length_of_time: lengthOfTime,
  error_message: errorMessage,
  on_close_alert: onCloseAlert,
  on_move: onMove,
  is_teleport_disabled: isTeleportDisabled,
  on_teleport: onTeleport,
  is_set_sail_disabled: isSetSailDisabled,
  on_set_sail: onSetSail,
  is_traverse_disabled: isTraverseDisabled,
  on_traverse: onTraverse,
  movement_restriction_notice: movementRestrictionNotice,
  is_conjure_enabled: isConjureEnabled,
  on_conjure: onConjure,
  is_view_location_enabled: isViewLocationEnabled,
  on_view_location: onViewLocation,
  is_kingdoms_enabled: isKingdomsEnabled,
  on_open_kingdoms: onOpenKingdoms,
  on_open_factions: onOpenFactions,
  is_character_dead: isCharacterDead,
  map_population_badge_props: mapPopulationBadgeProps,
  gem_world_actions_props: gemWorldActionsProps,
}: MapTabContentProps): ReactNode => {
  const isMovementDisabled = !canMove;
  const kingdomsAriaLabel = isKingdomsEnabled
    ? undefined
    : 'Revive your Character before performing Map actions.';

  const handleMoveNorth = (): void => onMove(-16, MapMovementTypes.NORTH);

  const handleMoveSouth = (): void => onMove(16, MapMovementTypes.SOUTH);

  const handleMoveWest = (): void => onMove(-16, MapMovementTypes.WEST);

  const handleMoveEast = (): void => onMove(16, MapMovementTypes.EAST);

  const renderTimerBar = (): ReactNode => {
    if (!showTimerBar) {
      return null;
    }

    return (
      <TimerBar
        length={lengthOfTime}
        title={'Movement Timeout'}
        additional_css={'my-2'}
      />
    );
  };

  const renderMapError = (): ReactNode => {
    if (isEmpty(errorMessage)) {
      return null;
    }

    return <ApiErrorAlert apiError={errorMessage} on_close={onCloseAlert} />;
  };

  const renderMovementRestrictionNotice = (): ReactNode => {
    if (movementRestrictionNotice === null) {
      return null;
    }

    return (
      <Alert variant={AlertVariant.WARNING}>{movementRestrictionNotice}</Alert>
    );
  };

  const renderDeadCharacterAlert = (): ReactNode => {
    if (!isCharacterDead) {
      return null;
    }

    return (
      <Alert variant={AlertVariant.DANGER}>
        Revive your Character before performing Map actions.
      </Alert>
    );
  };

  return (
    <>
      <div className="text-center">
        <Map
          additional_css={
            'h-[350px] border-2 border-gray-600 dark:border-gray-700'
          }
          zoom={2}
        />
      </div>
      {renderTimerBar()}
      {renderMapError()}
      {renderDeadCharacterAlert()}
      {renderMovementRestrictionNotice()}
      <div className="my-2 p-2">
        Map Position (X/Y): {characterMapPosition.x_position}/
        {characterMapPosition.y_position}
      </div>
      <MapPopulationBadge {...mapPopulationBadgeProps} />
      <div className="my-2 flex flex-col justify-center gap-2 p-2 md:flex-row">
        <Button
          on_click={handleMoveNorth}
          label={'North'}
          variant={ButtonVariant.PRIMARY}
          disabled={isMovementDisabled}
        />
        <Button
          on_click={handleMoveSouth}
          label={'South'}
          variant={ButtonVariant.PRIMARY}
          disabled={isMovementDisabled}
        />
        <Button
          on_click={handleMoveWest}
          label={'West'}
          variant={ButtonVariant.PRIMARY}
          disabled={isMovementDisabled}
        />
        <Button
          on_click={handleMoveEast}
          label={'East'}
          variant={ButtonVariant.PRIMARY}
          disabled={isMovementDisabled}
        />
      </div>

      <div className="my-2 flex flex-col justify-center gap-2 p-2 md:flex-row">
        <Button
          on_click={onTeleport}
          label={'Teleport'}
          variant={ButtonVariant.PRIMARY}
          disabled={isTeleportDisabled}
        />
        <Button
          on_click={onSetSail}
          label={'Set Sail'}
          variant={ButtonVariant.PRIMARY}
          disabled={isSetSailDisabled}
        />
        <Button
          on_click={onTraverse}
          label={'Traverse'}
          variant={ButtonVariant.PRIMARY}
          disabled={isTraverseDisabled}
        />
        <Button
          on_click={onConjure}
          label={'Conjure'}
          variant={ButtonVariant.PRIMARY}
          disabled={!isConjureEnabled}
        />
      </div>
      <div className="my-2 w-full p-2">
        <Button
          on_click={onViewLocation}
          label={'View Location'}
          variant={ButtonVariant.SUCCESS}
          additional_css={'w-full'}
          disabled={!isViewLocationEnabled}
        />
      </div>
      <div className="my-2 w-full p-2">
        <Button
          on_click={onOpenKingdoms}
          label={'My Kingdoms'}
          variant={ButtonVariant.PRIMARY}
          additional_css={'w-full'}
          disabled={!isKingdomsEnabled}
          aria_label={kingdomsAriaLabel}
        />
      </div>
      <div className="my-2 w-full p-2">
        <Button
          on_click={onOpenFactions}
          label={'Factions'}
          variant={ButtonVariant.PRIMARY}
          additional_css={'w-full'}
          data_guide_target={GuideTargets.MAP_FACTIONS}
        />
      </div>
      <GemWorldActions {...gemWorldActionsProps} />
    </>
  );
};

export default MapTabContent;
