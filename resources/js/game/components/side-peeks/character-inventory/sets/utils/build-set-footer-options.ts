import SetFooterOptionsParams from '../definitions/set-footer-options-params';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const buildRenameOption = (
  params: SetFooterOptionsParams
): SidePeekOptionDefinition[] => {
  if (!params.availability.can_rename) {
    return [];
  }

  return [
    {
      id: 'rename-set',
      label: 'Rename Set',
      variant: ButtonVariant.PRIMARY,
      on_click: params.on_rename,
    },
  ];
};

export const buildSetFooterOptions = (
  params: SetFooterOptionsParams
): SidePeekOptionDefinition[] => {
  const { availability } = params;

  if (availability.can_unequip) {
    return [
      {
        id: 'unequip-set',
        label: 'Unequip Set',
        loading_label: 'Unequipping...',
        variant: ButtonVariant.DANGER,
        disabled: params.is_equipment_restricted,
        loading: params.is_unequipping,
        on_click: params.on_unequip,
      },
      ...buildRenameOption(params),
    ];
  }

  const options: SidePeekOptionDefinition[] = [];

  if (availability.can_equip) {
    options.push({
      id: 'equip-set',
      label: 'Equip Set',
      loading_label: 'Equipping...',
      variant: ButtonVariant.SUCCESS,
      disabled: params.is_equipment_restricted,
      loading: params.is_equipping,
      on_click: params.on_equip,
    });
  }

  if (availability.can_save_equipped) {
    options.push({
      id: 'save-equipped-to-set',
      label: 'Save Equipped Here',
      loading_label: 'Saving...',
      variant: ButtonVariant.SUCCESS,
      disabled: params.is_equipment_restricted,
      loading: params.is_saving_equipped,
      on_click: params.on_save_equipped,
    });
  }

  if (availability.can_empty) {
    options.push({
      id: 'empty-set',
      label: 'Empty Set',
      loading_label: 'Emptying...',
      variant: ButtonVariant.DANGER,
      loading: params.is_emptying,
      on_click: params.on_empty,
    });
  }

  return [...options, ...buildRenameOption(params)];
};
