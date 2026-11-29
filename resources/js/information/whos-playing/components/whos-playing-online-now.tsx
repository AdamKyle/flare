import React, { ReactNode } from 'react';

import WhosPlayingOnlineNowProps from './types/whos-playing-online-now-props';

import { formatNumberWithCommas } from 'game-utils/format-number';

const WhosPlayingOnlineNow = ({
  online_now,
}: WhosPlayingOnlineNowProps): ReactNode => {
  return (
    <p className="flex flex-col justify-center gap-1 border-l-4 border-emerald-500 bg-gray-100 p-4 dark:border-emerald-400 dark:bg-gray-900">
      <span className="text-5xl font-black text-gray-800 tabular-nums dark:text-gray-300">
        {formatNumberWithCommas(online_now)}
      </span>
      <span className="text-sm text-gray-700 dark:text-gray-400">
        characters online right now
      </span>
    </p>
  );
};

export default WhosPlayingOnlineNow;
