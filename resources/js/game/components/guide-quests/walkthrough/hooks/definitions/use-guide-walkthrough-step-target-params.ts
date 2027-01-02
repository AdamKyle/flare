import { GuideQuestWalkthroughStepDefinition } from '../../../api/definitions/guide-quest-walkthrough-definition';
import { GuideTarget } from '../../registry/guide-targets';

export default interface UseGuideWalkthroughStepTargetParams {
  step: GuideQuestWalkthroughStepDefinition | null;
  recovery_key: number;
  on_prepare_target: (target: GuideTarget) => void;
  on_target_resolved: (
    step: GuideQuestWalkthroughStepDefinition,
    target: HTMLElement | null
  ) => void;
  on_optional_target_missing: () => Promise<void>;
  on_required_target_missing: () => void;
  on_step_cleanup: () => void;
}
