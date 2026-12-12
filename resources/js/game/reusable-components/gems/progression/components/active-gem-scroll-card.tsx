import React, { ReactNode, useState } from 'react';

import GemProfileStatusBadge from './gem-profile-status-badge';
import GemScrollPicker from './gem-scroll-picker';
import ActiveGemScrollCardProps from './types/active-gem-scroll-card-props';
import { CardVariant } from '../../../cards/enums/variant-card-variant';
import VariantCard from '../../../cards/variant-card';
import ActiveGemScrollRowDefinition from '../api/definitions/active-gem-scroll-row-definition';
import GemScrollFamily from '../types/gem-scroll-family';
import { resolveGemScrollCurrencyLabel } from '../utils/gem-scroll-currency-label';

import { formatPercent } from 'game-utils/format-number';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LoadingButton from 'ui/buttons/loading-button';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import TimerBar from 'ui/timer-bar/timer-bar';

const scrollTypeLabel = (gemScrollType: GemScrollFamily): string => {
  if (gemScrollType === 'xp') {
    return 'XP Scroll';
  }

  if (gemScrollType === 'currency') {
    return 'Currency Scroll';
  }

  return 'Item Scroll';
};

const renderScrollEffectRows = (
  scroll: ActiveGemScrollRowDefinition
): ReactNode => {
  if (scroll.gem_scroll_type === 'xp') {
    return (
      <>
        <Dt>Gem XP</Dt>
        <Dd>
          <span className="text-emerald-600 dark:text-emerald-400">
            +{formatPercent(scroll.gem_scroll_bonus)}
          </span>
        </Dd>
      </>
    );
  }

  if (scroll.gem_scroll_type === 'currency') {
    return (
      <>
        <Dt>
          {scroll.gem_scroll_currency_type
            ? resolveGemScrollCurrencyLabel(scroll.gem_scroll_currency_type)
            : 'Currency'}
        </Dt>
        <Dd>
          <span className="text-emerald-600 dark:text-emerald-400">
            +{formatPercent(scroll.gem_scroll_bonus)}
          </span>
        </Dd>
      </>
    );
  }

  return (
    <>
      <Dt>Item Bonus</Dt>
      <Dd>
        <span className="text-emerald-600 dark:text-emerald-400">
          +{formatPercent(scroll.gem_scroll_bonus)}
        </span>
      </Dd>
      <Dt>Socket Chance</Dt>
      <Dd>{formatPercent(scroll.gem_scroll_socket_chance ?? 0)}</Dd>
      <Dt>Pre-Gemmed Chance</Dt>
      <Dd>{formatPercent(scroll.gem_scroll_pre_gem_chance ?? 0)}</Dd>
    </>
  );
};

const ActiveGemScrollCard = ({
  scroll,
  character_id: characterId,
  acting,
  on_remove: onRemove,
  on_fill: onFill,
}: ActiveGemScrollCardProps): ReactNode => {
  const [fillMode, setFillMode] = useState(false);

  const startedAt = new Date(scroll.started_at).getTime();
  const expiresAt = new Date(scroll.expires_at).getTime();
  const totalDurationSeconds = Math.max(
    Math.round((expiresAt - startedAt) / 1000),
    0
  );
  const gemWorldName =
    scroll.generated_game_map_name ?? scroll.profile_name ?? '—';

  const handleFillUpClick = (): void => {
    setFillMode(true);
  };

  const handleFillSelect = (alchemyBagSlotId: number): void => {
    setFillMode(false);
    onFill(alchemyBagSlotId);
  };

  const renderFillControl = (): ReactNode => {
    if (!fillMode) {
      return null;
    }

    return (
      <GemScrollPicker
        character_id={characterId}
        gem_scroll_type={scroll.gem_scroll_type}
        gem_scroll_currency_type={scroll.gem_scroll_currency_type}
        disabled={acting}
        on_select={handleFillSelect}
      />
    );
  };

  return (
    <VariantCard
      variant={CardVariant.GEM_PROGRESS}
      aria_label={scroll.item_name}
    >
      <div className="flex min-w-0 flex-1 flex-col">
        <div className="flex flex-col gap-2">
          <div className="flex items-center justify-between gap-2">
            <span className="text-base font-semibold">{scroll.item_name}</span>
            <GemProfileStatusBadge
              is_current_profile={scroll.is_current_profile}
            />
          </div>

          <Dl>
            <Dt>Type</Dt>
            <Dd>{scrollTypeLabel(scroll.gem_scroll_type)}</Dd>
            {renderScrollEffectRows(scroll)}
            <Dt>Gem World</Dt>
            <Dd>{gemWorldName}</Dd>
          </Dl>

          <TimerBar
            length={totalDurationSeconds}
            complete_at={scroll.expires_at}
            detailed_time
            title="Time Remaining"
          />
        </div>

        <div className="mt-2 flex flex-wrap justify-end gap-2">
          <LoadingButton
            label="Fill Up"
            loading_label="Filling Up..."
            variant={ButtonVariant.ALCHEMY}
            disabled={acting}
            is_loading={acting}
            on_click={handleFillUpClick}
          />
          <LoadingButton
            label="Remove"
            loading_label="Removing..."
            variant={ButtonVariant.DANGER}
            disabled={acting}
            is_loading={acting}
            on_click={onRemove}
          />
        </div>

        {renderFillControl()}
      </div>
    </VariantCard>
  );
};

export default ActiveGemScrollCard;
