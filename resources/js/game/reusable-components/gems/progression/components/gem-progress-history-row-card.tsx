import React, { ReactNode } from 'react';

import GemProfileStatusBadge from './gem-profile-status-badge';
import GemProgressHistoryRowCardProps from './types/gem-progress-history-row-card-props';
import { CardVariant } from '../../../cards/enums/variant-card-variant';
import VariantCard from '../../../cards/variant-card';

import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';

const GemProgressHistoryRowCard = ({
  row,
}: GemProgressHistoryRowCardProps): ReactNode => {
  const gemWorldName = row.generated_game_map_name ?? row.profile_name ?? '—';

  return (
    <VariantCard variant={CardVariant.GEM_PROGRESS} aria_label={gemWorldName}>
      <div className="flex min-w-0 flex-1 flex-col">
        <div className="flex items-center justify-between gap-2">
          <span className="text-base font-semibold">{gemWorldName}</span>
          <GemProfileStatusBadge is_current_profile={row.is_current_profile} />
        </div>

        <Dl>
          <Dt>Type</Dt>
          <Dd>{row.is_map_profile ? 'Map Gem World' : 'Location Gem World'}</Dd>
          <Dt>Source</Dt>
          <Dd>{row.map_name ?? '—'}</Dd>
          <Dt>Personal Level</Dt>
          <Dd>{row.personal_level}</Dd>
          <Dt>Global Level</Dt>
          <Dd>{row.global_level}</Dd>
        </Dl>
      </div>
    </VariantCard>
  );
};

export default GemProgressHistoryRowCard;
