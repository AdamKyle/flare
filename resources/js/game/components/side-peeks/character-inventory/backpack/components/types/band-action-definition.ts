import { SelectedEquippableItemsOptions } from '../../enums/selected-equippable-items-options';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

export default interface BandActionDefinition {
  action: SelectedEquippableItemsOptions;
  label: string;
  variant: ButtonVariant;
  spans_both_columns: boolean;
}
