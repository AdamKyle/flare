import { match } from 'ts-pattern';

import { GuideQuestRequirementTone } from '../enums/guide-quest-requirement-tone';

export const requirementLabelStyles = (
  tone: GuideQuestRequirementTone,
  isDone: boolean
): string =>
  match({ tone, isDone })
    .with(
      { tone: GuideQuestRequirementTone.READY_BAND },
      () => 'text-emerald-800 dark:text-emerald-100'
    )
    .with({ isDone: true }, () => 'text-emerald-700 dark:text-emerald-300')
    .otherwise(() => 'text-mango-tango-800 dark:text-mango-tango-300');

export const requirementIconStyles = (
  tone: GuideQuestRequirementTone,
  isDone: boolean
): string => {
  const iconClass = isDone ? 'fas fa-check-circle' : 'far fa-circle';

  return `${iconClass} mt-1 ${requirementLabelStyles(tone, isDone)}`;
};
