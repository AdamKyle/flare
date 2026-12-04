import React, { ReactNode } from 'react';

import GemProfileStatusBadgeProps from './types/gem-profile-status-badge-props';

const GemProfileStatusBadge = ({
  is_current_profile: isCurrentProfile,
}: GemProfileStatusBadgeProps): ReactNode => {
  if (isCurrentProfile) {
    return (
      <span className="bg-de-york-100 text-de-york-800 dark:bg-de-york-900 dark:text-de-york-100 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap">
        Currently Applied
      </span>
    );
  }

  return (
    <span className="bg-glacier-100 text-glacier-800 dark:bg-glacier-800 dark:text-glacier-200 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap">
      Not Current
    </span>
  );
};

export default GemProfileStatusBadge;
