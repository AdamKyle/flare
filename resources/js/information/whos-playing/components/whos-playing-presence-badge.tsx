import React, { ReactNode } from 'react';

import WhosPlayingPresenceBadgeProps from './types/whos-playing-presence-badge-props';
import { WhosPlayingPresenceStatus } from '../enums/whos-playing-presence-status';

const WhosPlayingPresenceBadge = ({
  status,
}: WhosPlayingPresenceBadgeProps): ReactNode => {
  if (status === WhosPlayingPresenceStatus.IDLE) {
    return (
      <span className="text-marigold-700 dark:text-marigold-500">Idle</span>
    );
  }

  return <span className="text-emerald-700 dark:text-emerald-400">Online</span>;
};

export default WhosPlayingPresenceBadge;
