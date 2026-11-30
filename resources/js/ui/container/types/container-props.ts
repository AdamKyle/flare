import React from 'react';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

interface ContainerBaseProps {
  children: React.ReactNode;
  title: string;
  close_button_data_guide_target?: string;
  action_button_label?: string;
  action_button_variant?: ButtonVariant;
  is_page_title?: boolean;
}

interface ContainerHandlerActionProps {
  manageSectionVisibility: () => void;
  action_href?: never;
}

interface ContainerLinkActionProps {
  action_href: string;
  manageSectionVisibility?: never;
}

type ContainerProps = ContainerBaseProps &
  (ContainerHandlerActionProps | ContainerLinkActionProps);

export default ContainerProps;
