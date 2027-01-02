import React, { ReactNode } from 'react';

import GuideQuestHandInButtonProps from './types/guide-quest-hand-in-button-props';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const GuideQuestHandInButton = ({
  handing_in,
  disabled,
  on_click,
  additional_css,
}: GuideQuestHandInButtonProps): ReactNode => {
  const label = handing_in ? 'Handing in…' : 'Hand In';

  return (
    <Button
      label={label}
      aria_busy={handing_in}
      disabled={disabled || handing_in}
      on_click={on_click}
      variant={ButtonVariant.SUCCESS}
      additional_css={additional_css}
    />
  );
};

export default GuideQuestHandInButton;
