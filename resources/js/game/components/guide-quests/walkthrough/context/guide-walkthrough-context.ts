import { createContext } from 'react';

import { GuideWalkthroughInteractionSignal } from '../enums/guide-walkthrough-interaction-signal';
import { GuideTarget } from '../registry/guide-targets';

export interface GuideWalkthroughContextDefinition {
  active_guide_quest_id: number | null;
  active_target: GuideTarget | null;
  loading: boolean;
  error: string | null;
  startWalkthrough: (
    guideQuestId: number,
    start_over: boolean
  ) => Promise<boolean>;
  clearWalkthroughError: () => void;
  closeWalkthrough: () => void;
  completeTargetInteraction: (
    target: GuideTarget,
    signal: GuideWalkthroughInteractionSignal
  ) => void;
  registerTargetCleanup: (
    target: GuideTarget,
    cleanup: () => void
  ) => () => void;
  registerTargetPreparation: (
    target: GuideTarget,
    prepare: () => void
  ) => () => void;
  target_blockers: Partial<Record<GuideTarget, string>>;
  reportTargetBlocker: (target: GuideTarget, reason: string | null) => void;
}

export const GuideWalkthroughContext =
  createContext<GuideWalkthroughContextDefinition | null>(null);
