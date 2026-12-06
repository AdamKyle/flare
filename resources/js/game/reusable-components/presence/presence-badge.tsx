import React, { ReactNode } from 'react';

import { PRESENCE_LABELS } from './enums/presence-status';
import {
  BADGE_COLOR_CLASS_NAMES,
  LIGHT_SURFACE_BADGE_COLOR_CLASS_NAMES,
} from './styles/presence-badge-styles';
import PresenceBadgeProps from './types/presence-badge-props';

const PresenceBadge = ({
  status,
  is_on_light_surface: isOnLightSurface = false,
}: PresenceBadgeProps): ReactNode => {
  const colorClassNames = isOnLightSurface
    ? LIGHT_SURFACE_BADGE_COLOR_CLASS_NAMES
    : BADGE_COLOR_CLASS_NAMES;

  return (
    <span className={colorClassNames[status]}>{PRESENCE_LABELS[status]}</span>
  );
};

export default PresenceBadge;
