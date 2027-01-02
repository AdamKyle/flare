import { ReactNode } from 'react';

import { ButtonVariant } from '../enums/button-variant-enum';

export default interface LinkButtonProps {
  label: string | ReactNode;
  variant: ButtonVariant;
  on_click: () => void;
  aria_label?: string;
  aria_expanded?: boolean;
  additional_css?: string;
  disabled?: boolean;
  is_external?: boolean;
  data_guide_target?: string;
}
