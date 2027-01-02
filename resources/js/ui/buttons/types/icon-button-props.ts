import { ReactNode } from 'react';

import { ButtonVariant } from '../enums/button-variant-enum';

export default interface IconButtonProps {
  on_click: () => void;
  variant: ButtonVariant;
  icon?: ReactNode;
  label?: string;
  disabled?: boolean;
  additional_css?: string;
  aria_label?: string;
  aria_busy?: boolean;
  aria_pressed?: boolean;
  center_content?: boolean;
  status_indicator?: ReactNode;
  data_guide_target?: string;
  data_guide_target_complete?: boolean;
}
