import clsx from 'clsx';
import React, { ReactNode } from 'react';

import { DOT_COLOR_CLASS_NAMES } from './styles/presence-dot-styles';
import PresenceDotProps from './types/presence-dot-props';

const PresenceDot = ({
  status,
  fallback_color_class_name: fallbackColorClassName,
}: PresenceDotProps): ReactNode => {
  const dotColorClassName = status
    ? DOT_COLOR_CLASS_NAMES[status]
    : fallbackColorClassName;

  return (
    <span
      className={clsx('size-2.25 shrink-0 rounded-full', dotColorClassName)}
      aria-hidden="true"
    />
  );
};

export default PresenceDot;
