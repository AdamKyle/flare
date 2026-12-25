import { isSelfUseAlchemyBoonItem } from './resolve-alchemy-legal-use-count';
import BaseUsableItemDefinition from '../../../../../api-definitions/items/usable-item-definitions/base-usable-item-definition';
import UsableItemDetailOptionsParams from '../definitions/usable-item-detail-options-params';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const buildUseItemOptions = (
  params: UsableItemDetailOptionsParams,
  slotId: number
): SidePeekOptionDefinition[] => [
  {
    id: 'use-item',
    label: 'Use Item',
    loading_label: 'Using Item...',
    variant: ButtonVariant.ALCHEMY,
    loading: params.is_mutating,
    on_click: () => params.on_use_one(slotId),
  },
];

const buildQuantityModeOptions = (
  params: UsableItemDetailOptionsParams,
  slotId: number
): SidePeekOptionDefinition[] => [
  {
    id: 'use-quantity',
    label: `Use ${params.quantity}`,
    loading_label: `Using ${params.quantity}...`,
    variant: ButtonVariant.ALCHEMY,
    loading: params.is_mutating,
    on_click: () => params.on_use_quantity(slotId, params.quantity),
  },
  {
    id: 'cancel-quantity',
    label: 'Cancel',
    variant: ButtonVariant.DANGER,
    disabled: params.is_mutating,
    on_click: params.on_cancel_quantity_mode,
  },
];

const buildStackOptions = (
  params: UsableItemDetailOptionsParams,
  item: BaseUsableItemDefinition,
  slotId: number
): SidePeekOptionDefinition[] => {
  const options: SidePeekOptionDefinition[] = [];

  if (params.legal_use_count >= 1) {
    options.push({
      id: 'use-x',
      label: 'Use X',
      variant: ButtonVariant.ALCHEMY,
      disabled: params.is_mutating,
      on_click: params.on_start_quantity_mode,
    });
  }

  if (params.legal_use_count === item.amount && item.amount > 1) {
    options.push({
      id: 'use-all',
      label: 'Use All',
      loading_label: 'Using All...',
      variant: ButtonVariant.ALCHEMY,
      loading: params.is_mutating,
      on_click: () => params.on_use_all(slotId),
    });
  }

  return options;
};

export const buildUsableItemDetailOptions = (
  params: UsableItemDetailOptionsParams
): SidePeekOptionDefinition[] => {
  const { item } = params;

  if (!item || item.slot_id === null || !isSelfUseAlchemyBoonItem(item)) {
    return [];
  }

  const slotId = item.slot_id;

  if (!item.can_stack) {
    if (params.legal_use_count < 1) {
      return [];
    }

    return buildUseItemOptions(params, slotId);
  }

  if (item.amount === 1) {
    if (params.legal_use_count !== 1) {
      return [];
    }

    return buildUseItemOptions(params, slotId);
  }

  if (params.is_quantity_mode) {
    return buildQuantityModeOptions(params, slotId);
  }

  return buildStackOptions(params, item, slotId);
};
