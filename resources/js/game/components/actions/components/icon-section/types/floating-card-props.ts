import { ReactNode } from 'react';

import { FloatingCardHeaderVariant } from '../enums/floating-card-header-variant';

export default interface FloatingCardProps {
  title: string;
  close_action: () => void;
  back_action?: () => void;
  close_button_data_guide_target?: string;
  header_variant?: FloatingCardHeaderVariant;
  children: ReactNode | ReactNode[];
}
