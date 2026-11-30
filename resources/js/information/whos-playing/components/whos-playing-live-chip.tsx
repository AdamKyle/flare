import React, { ReactNode } from 'react';

const WhosPlayingLiveChip = (): ReactNode => {
  return (
    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold tracking-wide text-emerald-700 uppercase dark:bg-emerald-900 dark:text-emerald-300">
      <span
        className="h-2 w-2 animate-pulse rounded-full bg-emerald-500 motion-reduce:animate-none dark:bg-emerald-400"
        aria-hidden="true"
      />
      Updates live
    </span>
  );
};

export default WhosPlayingLiveChip;
