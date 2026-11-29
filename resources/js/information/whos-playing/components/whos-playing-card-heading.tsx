import React, { ReactNode } from 'react';

import WhosPlayingCardHeadingProps from './types/whos-playing-card-heading-props';

const WhosPlayingCardHeading = ({
  id,
  title,
}: WhosPlayingCardHeadingProps): ReactNode => {
  return (
    <h2
      id={id}
      className="mb-3.5 text-xl font-bold text-balance text-gray-800 dark:text-gray-300"
    >
      {title}
    </h2>
  );
};

export default WhosPlayingCardHeading;
