import React, { ReactNode } from 'react';

import WhosPlayingCardHeadingProps from './types/whos-playing-card-heading-props';

const WhosPlayingCardHeading = ({
  id,
  title,
  subtitle,
  accessory,
}: WhosPlayingCardHeadingProps): ReactNode => {
  const renderSubtitle = (): ReactNode => {
    if (!subtitle) {
      return null;
    }

    return (
      <p className="text-sm text-gray-700 dark:text-gray-300">{subtitle}</p>
    );
  };

  return (
    <div className="mb-3.5 flex flex-wrap items-center justify-between gap-2.5">
      <h2
        id={id}
        className="text-xl font-bold text-balance text-gray-800 dark:text-gray-300"
      >
        {title}
      </h2>
      {renderSubtitle()}
      {accessory}
    </div>
  );
};

export default WhosPlayingCardHeading;
