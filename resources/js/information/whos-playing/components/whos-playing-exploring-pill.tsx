import React, { ReactNode } from 'react';

const WhosPlayingExploringPill = (): ReactNode => {
  return (
    <span className="bg-mango-tango-100 text-mango-tango-900 dark:bg-mango-tango-950 dark:text-mango-tango-300 mt-0.5 inline-flex w-fit items-center gap-1 rounded-full px-2 py-0.5 text-xs font-bold">
      <i className="ra ra-compass" aria-hidden="true" />
      Automating
    </span>
  );
};

export default WhosPlayingExploringPill;
