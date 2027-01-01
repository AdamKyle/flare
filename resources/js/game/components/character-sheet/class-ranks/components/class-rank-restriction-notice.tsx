import React, { ReactNode } from 'react';

import ClassRankRestrictionNoticeProps from './types/class-rank-restriction-notice-props';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';

const ClassRankRestrictionNotice = ({
  restriction_message: restrictionMessage,
}: ClassRankRestrictionNoticeProps): ReactNode => {
  return (
    <Alert variant={AlertVariant.WARNING}>
      You cannot change your Class or Class Specialties right now.{' '}
      {restrictionMessage}
    </Alert>
  );
};

export default ClassRankRestrictionNotice;
