import React, { ReactNode, useEffect, useRef } from 'react';

import GuideQuestRewardChips from './guide-quest-reward-chips';
import GuideQuestHandInAlertProps from './types/guide-quest-hand-in-alert-props';
import { formatGuideQuestRewardText } from '../utils/format-guide-quest-reward-text';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';

const GuideQuestHandInAlert = ({
  result,
  on_close,
}: GuideQuestHandInAlertProps): ReactNode => {
  const alertRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (!result) {
      return;
    }

    alertRef.current?.focus();
  }, [result]);

  const renderRewards = (): ReactNode => {
    if (!result || formatGuideQuestRewardText(result.quest) === '') {
      return null;
    }

    return (
      <div className="mt-2 flex flex-wrap items-center gap-2 pl-6 text-sm">
        <span>Rewards added:</span>
        <GuideQuestRewardChips quest={result.quest} />
      </div>
    );
  };

  if (!result) {
    return null;
  }

  return (
    <div ref={alertRef} tabIndex={-1} className="focus:outline-none">
      <Alert variant={AlertVariant.SUCCESS} closable on_close={on_close}>
        <p className="flex items-start gap-2">
          <i className="fas fa-check-circle mt-1" aria-hidden="true" />
          <span>{result.message}</span>
        </p>
        {renderRewards()}
      </Alert>
    </div>
  );
};

export default GuideQuestHandInAlert;
