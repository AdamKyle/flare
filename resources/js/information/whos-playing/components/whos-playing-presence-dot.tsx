import clsx from 'clsx';
import React, { ReactNode } from 'react';

import {
  DOT_COLOR_CLASS_NAMES,
  PLAYED_DOT_COLOR_CLASS_NAME,
} from './styles/whos-playing-presence-dot-styles';
import WhosPlayingPresenceDotProps from './types/whos-playing-presence-dot-props';

const WhosPlayingPresenceDot = ({
  status,
}: WhosPlayingPresenceDotProps): ReactNode => {
  const dotColorClassName = status
    ? DOT_COLOR_CLASS_NAMES[status]
    : PLAYED_DOT_COLOR_CLASS_NAME;

  return (
    <span
      className={clsx('size-2.25 shrink-0 rounded-full', dotColorClassName)}
      aria-hidden="true"
    />
  );
};

export default WhosPlayingPresenceDot;
