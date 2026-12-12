import React, { ReactNode } from 'react';

import MapPlayersChangedBannerProps from './types/map-players-changed-banner-props';
import { PLAYER_LIST_CHANGED_MESSAGE } from '../constants/player-list-changed-message';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';

const MapPlayersChangedBanner = ({
  on_refresh: onRefresh,
}: MapPlayersChangedBannerProps): ReactNode => (
  <Alert variant={AlertVariant.INFO}>
    {PLAYER_LIST_CHANGED_MESSAGE}{' '}
    <LinkButton
      label="Click here to refresh."
      variant={ButtonVariant.PRIMARY}
      on_click={onRefresh}
    />
  </Alert>
);

export default MapPlayersChangedBanner;
