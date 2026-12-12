import React, { ReactNode } from 'react';

import { useInfiniteScroll } from '../../../../utils/hooks/use-infinite-scroll';
import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import { MonsterGemEffectContextDefinition } from '../api/definitions/monster-detail-definition';
import MonsterSpecialLocationEffectsTabPanelProps from '../types/monster-special-location-effects-tab-panel-props';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const MonsterSpecialLocationEffectsTabPanel = ({
  contexts,
  loading,
  loading_more: loadingMore,
  error,
  has_more: hasMore,
  on_load_next: onLoadNext,
  on_open_context: onOpenContext,
}: MonsterSpecialLocationEffectsTabPanelProps): ReactNode => {
  const handleEndReached = (): void => {
    if (!hasMore || loadingMore) {
      return;
    }

    onLoadNext();
  };

  const { handleScroll } = useInfiniteScroll({
    on_end_reached: handleEndReached,
  });

  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.LOCATION);

  const renderContextName = (
    context: MonsterGemEffectContextDefinition
  ): ReactNode => {
    const contextName = context.location?.name ?? context.game_map?.name;

    if (!contextName) {
      return null;
    }

    return (
      <span className={`text-xs ${secondaryTextStyles}`}>{contextName}</span>
    );
  };

  const renderContextCard = (
    context: MonsterGemEffectContextDefinition
  ): ReactNode => {
    return (
      <VariantCard
        key={context.key}
        variant={CardVariant.LOCATION}
        aria_label={`Open transformed stats for ${context.label}`}
        on_click={() => onOpenContext?.(context)}
      >
        <i
          className={`fas fa-map-marker-alt text-2xl ${secondaryTextStyles}`}
          aria-hidden="true"
        />
        <div className="flex min-w-0 flex-1 flex-col gap-1">
          <span className="text-sm font-semibold break-words">
            {context.label}
          </span>
          {renderContextName(context)}
        </div>
      </VariantCard>
    );
  };

  if (loading && contexts.length === 0) {
    return <InfiniteLoader />;
  }

  if (error) {
    return <Alert variant={AlertVariant.DANGER}>{error}</Alert>;
  }

  return (
    <InfiniteScroll height_class="max-h-[32rem]" handle_scroll={handleScroll}>
      <div className="flex flex-col gap-2">
        {contexts.map(renderContextCard)}
        {loadingMore && <InfiniteLoader />}
      </div>
    </InfiniteScroll>
  );
};

export default MonsterSpecialLocationEffectsTabPanel;
