import React, { ReactNode } from 'react';

import UsableItemActionFeedbackProps from './types/usable-item-action-feedback-props';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';

const UsableItemActionFeedback = ({
  error,
  success_message,
}: UsableItemActionFeedbackProps): ReactNode => {
  if (!error && !success_message) {
    return null;
  }

  const variant = error ? AlertVariant.DANGER : AlertVariant.SUCCESS;

  return <Alert variant={variant}>{error ?? success_message}</Alert>;
};

export default UsableItemActionFeedback;
