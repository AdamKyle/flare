import { GuideQuestWalkthroughStepDefinition } from '../../api/definitions/guide-quest-walkthrough-definition';

export const resolveResumeGuideStepIndex = (
  steps: GuideQuestWalkthroughStepDefinition[],
  currentStepId: number | null,
  isStepReachable: (step: GuideQuestWalkthroughStepDefinition) => boolean
): number => {
  const savedIndex = steps.findIndex((step) => step.id === currentStepId);

  if (savedIndex <= 0) {
    return 0;
  }

  if (!isStepReachable(steps[savedIndex])) {
    return 0;
  }

  return savedIndex;
};
