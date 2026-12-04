import React, { ReactNode } from 'react';

import { PresenceStatus } from './enums/presence-status';
import PresenceBadgeProps from './types/presence-badge-props';

const PresenceBadge = ({ status }: PresenceBadgeProps): ReactNode => {
  if (status === PresenceStatus.IDLE) {
    return (
      <span className="text-marigold-700 dark:text-marigold-500">Idle</span>
    );
  }

  return <span className="text-emerald-700 dark:text-emerald-400">Online</span>;
};

export default PresenceBadge;
