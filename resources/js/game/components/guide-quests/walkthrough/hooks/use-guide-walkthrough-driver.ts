import { Driver } from 'driver.js';
import { useCallback, useEffect, useRef } from 'react';

import UseGuideWalkthroughDriverDefinition from './definitions/use-guide-walkthrough-driver-definition';
import { presentGuideStep } from '../driver/driver-adapter';
import PresentGuideStepParams from '../types/present-guide-step-params';

const resolveStickyHeaderBottom = (): number =>
  document.getElementById('app-header')?.getBoundingClientRect().bottom ?? 0;

const isTargetOutOfView = (targetRect: DOMRect): boolean =>
  targetRect.bottom <= 0 ||
  targetRect.right <= 0 ||
  targetRect.top >= window.innerHeight ||
  targetRect.left >= window.innerWidth ||
  targetRect.bottom <= resolveStickyHeaderBottom();

// The game scrolls inside <main>, which driver.js does not listen to, so the
// scroll is instant and the popover is refreshed on the next frame.
const scrollTargetIntoView = (target: HTMLElement): void => {
  target.scrollIntoView({
    block: 'center',
    inline: 'center',
    behavior: 'auto',
  });
};

export const useGuideWalkthroughDriver =
  (): UseGuideWalkthroughDriverDefinition => {
    const driverRef = useRef<Driver | null>(null);
    const activeTargetRef = useRef<HTMLElement | null>(null);
    const targetRectRef = useRef<DOMRect | null>(null);
    const pendingAnimationFrameRef = useRef<number | null>(null);
    const mutationObserverRef = useRef<MutationObserver | null>(null);
    const resizeObserverRef = useRef<ResizeObserver | null>(null);
    const internalDestroyRef = useRef(false);

    const scheduleGeometryRefresh = useCallback((): void => {
      if (pendingAnimationFrameRef.current !== null) {
        return;
      }

      pendingAnimationFrameRef.current = window.requestAnimationFrame(() => {
        pendingAnimationFrameRef.current = null;

        const driverInstance = driverRef.current;
        const target = activeTargetRef.current;

        if (!driverInstance || !target || !target.isConnected) {
          return;
        }

        const nextRect = target.getBoundingClientRect();
        const previousRect = targetRectRef.current;
        const geometryChanged =
          !previousRect ||
          nextRect.x !== previousRect.x ||
          nextRect.y !== previousRect.y ||
          nextRect.width !== previousRect.width ||
          nextRect.height !== previousRect.height;

        if (!geometryChanged) {
          return;
        }

        targetRectRef.current = nextRect;

        if (!isTargetOutOfView(nextRect)) {
          driverInstance.refresh();

          return;
        }

        scrollTargetIntoView(target);

        pendingAnimationFrameRef.current = window.requestAnimationFrame(() => {
          pendingAnimationFrameRef.current = null;

          if (
            driverRef.current !== driverInstance ||
            activeTargetRef.current !== target ||
            !target.isConnected
          ) {
            return;
          }

          targetRectRef.current = target.getBoundingClientRect();
          driverInstance.refresh();
        });
      });
    }, []);

    const destroyDriver = useCallback((): void => {
      if (pendingAnimationFrameRef.current !== null) {
        window.cancelAnimationFrame(pendingAnimationFrameRef.current);
        pendingAnimationFrameRef.current = null;
      }

      mutationObserverRef.current?.disconnect();
      mutationObserverRef.current = null;
      resizeObserverRef.current?.disconnect();
      resizeObserverRef.current = null;
      window.removeEventListener('resize', scheduleGeometryRefresh);
      activeTargetRef.current = null;
      targetRectRef.current = null;

      internalDestroyRef.current = true;

      try {
        driverRef.current?.destroy();
      } finally {
        internalDestroyRef.current = false;
        driverRef.current = null;
      }
    }, [scheduleGeometryRefresh]);

    const presentDriverStep = useCallback(
      (params: PresentGuideStepParams): void => {
        destroyDriver();
        driverRef.current = presentGuideStep({
          ...params,
          on_close: () => {
            if (internalDestroyRef.current) {
              return;
            }

            params.on_close();
          },
        });

        if (!params.element) {
          return;
        }

        activeTargetRef.current = params.element;
        targetRectRef.current = params.element.getBoundingClientRect();

        if (isTargetOutOfView(targetRectRef.current)) {
          scrollTargetIntoView(params.element);
          targetRectRef.current = null;
          scheduleGeometryRefresh();
        }

        resizeObserverRef.current = new ResizeObserver(scheduleGeometryRefresh);
        resizeObserverRef.current.observe(params.element);

        mutationObserverRef.current = new MutationObserver(
          scheduleGeometryRefresh
        );
        mutationObserverRef.current.observe(document.body, {
          childList: true,
          subtree: true,
          attributes: true,
          attributeFilter: ['class', 'style', 'hidden', 'aria-hidden'],
        });

        window.addEventListener('resize', scheduleGeometryRefresh);
      },
      [destroyDriver, scheduleGeometryRefresh]
    );

    useEffect(() => destroyDriver, [destroyDriver]);

    return { presentDriverStep, destroyDriver };
  };
