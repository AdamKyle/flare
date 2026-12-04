import { ReactNode } from 'react';

import { CardVariant } from '../enums/variant-card-variant';

export default interface VariantCardProps {
  variant: CardVariant;
  aria_label: string;
  aria_describedby?: string;
  data_guide_target?: string;
  children: ReactNode;
  on_click?: () => void;
}
