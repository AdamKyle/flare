import React, { ReactNode } from 'react';

import GuideQuestLinkButtonProps from './types/guide-quest-link-button-props';

const GuideQuestLinkButton = ({
  label,
  on_click,
  aria_label,
  aria_expanded,
  disabled,
}: GuideQuestLinkButtonProps): ReactNode => (
  <button
    type="button"
    onClick={on_click}
    aria-label={aria_label}
    aria-expanded={aria_expanded}
    disabled={disabled}
    className="text-danube-800 hover:text-danube-700 focus-visible:ring-danube-400 dark:text-danube-200 dark:hover:text-danube-100 dark:focus-visible:ring-danube-200 self-start rounded-sm text-sm underline focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60"
  >
    {label}
  </button>
);

export default GuideQuestLinkButton;
