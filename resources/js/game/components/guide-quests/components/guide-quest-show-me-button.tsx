import React, { ReactNode } from 'react';

import GuideQuestShowMeButtonProps from './types/guide-quest-show-me-button-props';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const GuideQuestShowMeButton = ({
  loading,
  disabled,
  on_click,
}: GuideQuestShowMeButtonProps): ReactNode => {
  const label = loading ? 'Loading guide…' : 'Show me';

  return (
    <Button
      label={label}
      aria_busy={loading}
      disabled={loading || disabled}
      on_click={on_click}
      variant={ButtonVariant.PRIMARY}
    />
  );
};

export default GuideQuestShowMeButton;
