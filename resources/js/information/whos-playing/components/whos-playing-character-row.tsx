import React, { ReactNode } from 'react';

import WhosPlayingCharacterRowProps from './types/whos-playing-character-row-props';
import WhosPlayingExploringPill from './whos-playing-exploring-pill';
import PresenceBadge from '../../../game/reusable-components/presence/presence-badge';
import PresenceDot from '../../../game/reusable-components/presence/presence-dot';
import { formatPlayDuration } from '../utils/format-play-duration';

import { formatNumberWithCommas } from 'game-utils/format-number';

const PLAYED_DOT_COLOR_CLASS_NAME = 'bg-gray-600 dark:bg-gray-500';

const WhosPlayingCharacterRow = ({
  character,
  duration_label: durationLabel,
  presence_status: presenceStatus,
  active_ago: activeAgo,
}: WhosPlayingCharacterRowProps): ReactNode => {
  const renderPresenceBadge = (): ReactNode => {
    if (!presenceStatus) {
      return null;
    }

    return <PresenceBadge status={presenceStatus} />;
  };

  const renderExploringPill = (): ReactNode => {
    if (!character.currently_exploring) {
      return null;
    }

    return <WhosPlayingExploringPill />;
  };

  return (
    <li className="flex flex-col gap-1 px-0.5 py-3 text-gray-700 sm:flex-row sm:items-start sm:justify-between sm:gap-4 dark:text-gray-300">
      <div className="flex min-w-0 flex-col gap-0.5">
        <span className="flex min-w-0 items-center gap-2 font-bold wrap-anywhere text-gray-800 dark:text-gray-300">
          <PresenceDot
            status={presenceStatus}
            fallback_color_class_name={PLAYED_DOT_COLOR_CLASS_NAME}
          />
          {character.name}
          {renderPresenceBadge()}
        </span>
        <span className="text-sm">
          Level {formatNumberWithCommas(character.level)} on{' '}
          {character.map ?? 'Unknown map'}
        </span>
        {renderExploringPill()}
      </div>
      <div className="flex flex-wrap gap-x-2.5 gap-y-0.5 text-sm sm:shrink-0 sm:flex-col sm:items-end sm:text-right sm:whitespace-nowrap">
        <span>
          {durationLabel}{' '}
          <strong className="text-base font-bold text-gray-800 tabular-nums dark:text-gray-300">
            {formatPlayDuration(character.duration)}
          </strong>
        </span>
        <span>Active {activeAgo}</span>
      </div>
    </li>
  );
};

export default WhosPlayingCharacterRow;
