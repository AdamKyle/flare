import { GuideTarget } from '../registry/guide-targets';

export const registerGuideTargetCallback = (
  callbacksByTarget: Map<GuideTarget, Set<() => void>>,
  target: GuideTarget,
  callback: () => void
): (() => void) => {
  const callbacks = callbacksByTarget.get(target) ?? new Set();
  callbacks.add(callback);
  callbacksByTarget.set(target, callbacks);

  return () => {
    callbacks.delete(callback);

    if (callbacks.size === 0) {
      callbacksByTarget.delete(target);
    }
  };
};
