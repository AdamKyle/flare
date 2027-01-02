import { driver, Driver } from 'driver.js';
import 'driver.js/dist/driver.css';

import { GuideWalkthroughInteraction } from '../enums/guide-walkthrough-interaction';
import PresentGuideStepParams from '../types/present-guide-step-params';
import { resolveGuideStepInteraction } from '../utils/resolve-guide-step-interaction';

// Show me cannot be dismissed: no close button, Escape or overlay click ends it.
export const presentGuideStep = ({
  step,
  element,
  on_continue,
}: PresentGuideStepParams): Driver => {
  const reduceMotion = window.matchMedia(
    '(prefers-reduced-motion: reduce)'
  ).matches;
  const presentation = resolveGuideStepInteraction(step);
  const isOpenAndSelect =
    presentation.interaction === GuideWalkthroughInteraction.OPEN_AND_SELECT;
  const driverInstance = driver({
    animate: !reduceMotion,
    popoverClass: 'tlessa-guide-popover',
    allowClose: false,
    allowKeyboardControl: !isOpenAndSelect,
    overlayClickBehavior: () => undefined,
    disableActiveInteraction: false,
    showButtons: ['next'],
    nextBtnText: 'Continue',
    doneBtnText: 'Finish',
    onNextClick: on_continue,
  });

  driverInstance.highlight({
    element: element ?? undefined,
    popover: {
      title: step.title,
      description: step.content,
      side: presentation.popover_side,
      align: presentation.popover_align,
      showButtons:
        presentation.interaction === GuideWalkthroughInteraction.CONTINUE
          ? ['next']
          : [],
    },
  });

  return driverInstance;
};
