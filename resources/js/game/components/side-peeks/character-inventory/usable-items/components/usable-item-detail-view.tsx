import React, { ReactNode } from 'react';

import CurrencyCacheUsableItemAction from './currency-cache-usable-item-action';
import DestroyAlchemyActions from './destroy-alchemy-actions';
import GemScrollUsableItemAction from './gem-scroll-usable-item-action';
import SpecialUsableItemGuidance from './special-usable-item-guidance';
import UsableItemDetailViewProps from './types/usable-item-detail-view-props';
import UsableItemActionFeedback from './usable-item-action-feedback';
import InventoryStackBody from '../../components/inventory-stack-body';
import UsableItem from '../usable-item';

import { StackedCardContentMode } from 'ui/cards/enums/stacked-card-content-mode';
import StackedCard from 'ui/cards/stacked-card';
import NumberField from 'ui/forms/number-field';

const UsableItemDetailView = ({
  item,
  character_id,
  use_error,
  use_success_message,
  cache_error,
  cache_success_message,
  using_cache_slot_id,
  is_quantity_mode,
  quantity,
  legal_use_count,
  is_mutating,
  on_close,
  on_use_cache,
  on_quantity_change,
  on_gem_scroll_activated,
  on_destroyed,
}: UsableItemDetailViewProps): ReactNode => {
  const slotId = item.slot_id;
  const isSpecialItem = item.holy_level !== null || item.damages_kingdoms;

  const handleUseCache = (): void => {
    if (slotId === null) {
      return;
    }

    on_use_cache(slotId);
  };

  const renderSpecialGuidance = () => {
    if (!isSpecialItem) {
      return null;
    }

    return <SpecialUsableItemGuidance item={item} />;
  };

  const renderGemScrollAction = () => {
    if (slotId === null || item.gem_scroll_type === null) {
      return null;
    }

    return (
      <GemScrollUsableItemAction
        item={item}
        character_id={character_id}
        on_activated={on_gem_scroll_activated}
      />
    );
  };

  const renderCurrencyCacheAction = () => {
    if (
      slotId === null ||
      item.currency_cache_type === null ||
      item.cache_amount === null
    ) {
      return null;
    }

    return (
      <CurrencyCacheUsableItemAction
        currency_cache_type={item.currency_cache_type}
        cache_amount={item.cache_amount}
        is_using={using_cache_slot_id === slotId}
        on_use={handleUseCache}
      />
    );
  };

  const renderQuantityControl = () => {
    if (!is_quantity_mode || slotId === null) {
      return null;
    }

    return (
      <NumberField
        id={`detail-use-quantity-${slotId}`}
        label="Use quantity"
        value={String(quantity)}
        on_change={on_quantity_change}
        min={1}
        max={legal_use_count}
        disabled={is_mutating}
      />
    );
  };

  const renderDestroyItem = () => {
    if (slotId === null || item.currency_cache_type !== null) {
      return null;
    }

    return (
      <DestroyAlchemyActions
        character_id={character_id}
        slot_id={slotId}
        item_name={item.name}
        on_destroyed={on_destroyed}
      />
    );
  };

  return (
    <StackedCard
      on_close={on_close}
      aria_label="Usable Item Details"
      content_mode={StackedCardContentMode.FULL_BLEED}
    >
      <InventoryStackBody>
        <div className="flex flex-col gap-3 px-4">
          <UsableItem item={item} />
          <UsableItemActionFeedback
            error={use_error}
            success_message={use_success_message}
          />
          {renderSpecialGuidance()}
          {renderGemScrollAction()}
          <UsableItemActionFeedback
            error={cache_error}
            success_message={cache_success_message}
          />
          {renderCurrencyCacheAction()}
          {renderQuantityControl()}
          {renderDestroyItem()}
        </div>
      </InventoryStackBody>
    </StackedCard>
  );
};

export default UsableItemDetailView;
