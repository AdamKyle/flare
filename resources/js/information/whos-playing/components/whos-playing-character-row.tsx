import React, { ReactNode } from 'react';

import WhosPlayingCharacterRowProps from './types/whos-playing-character-row-props';
import WhosPlayingPresenceBadge from './whos-playing-presence-badge';
import { formatPlayDuration } from '../utils/format-play-duration';

import { formatNumberWithCommas } from 'game-utils/format-number';

const WhosPlayingCharacterRow = ({
  character,
  duration_label: durationLabel,
  presence_status: presenceStatus,
}: WhosPlayingCharacterRowProps): ReactNode => {
  return (
    <li className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2 text-gray-800 dark:text-gray-300">
      <span className="flex items-center gap-2">
        <span className="font-medium">{character.name}</span>
        {presenceStatus && <WhosPlayingPresenceBadge status={presenceStatus} />}
      </span>
      <span>Level {formatNumberWithCommas(character.level)}</span>
      <span>{character.map ?? 'Unknown map'}</span>
      {character.currently_exploring && <span>Exploring</span>}
      <span>
        {durationLabel} {formatPlayDuration(character.duration)}
      </span>
    </li>
  );
};

export default WhosPlayingCharacterRow;
