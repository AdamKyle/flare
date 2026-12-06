import clsx from 'clsx';
import React, { ReactNode } from 'react';

import {
  DOT_COLOR_CLASS_NAMES,
  LIGHT_SURFACE_DOT_COLOR_CLASS_NAMES,
} from './styles/presence-dot-styles';
import PresenceDotProps from './types/presence-dot-props';

const PresenceDot = ({
  status,
  fallback_color_class_name: fallbackColorClassName,
  is_on_light_surface: isOnLightSurface = false,
}: PresenceDotProps): ReactNode => {
  const colorClassNames = isOnLightSurface
    ? LIGHT_SURFACE_DOT_COLOR_CLASS_NAMES
    : DOT_COLOR_CLASS_NAMES;
  const dotColorClassName = status
    ? colorClassNames[status]
    : fallbackColorClassName;

  return (
    <span
      className={clsx('size-2.25 shrink-0 rounded-full', dotColorClassName)}
      aria-hidden="true"
    />
  );
};

export default PresenceDot;
