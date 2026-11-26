import { useEffect, useRef } from 'react';

import { MapPopulationWebsocketEvents } from '../enums/map-population-websocket-events';
import { MapPopulationUpdatedEventDefinition } from '../event-data-definitions/map-population-updated-event-definition';

import { ChannelType } from 'websockets/enums/channel-type';
import { useWebsocket } from 'websockets/hooks/use-websocket';

const MAX_REFRESH_JITTER_MS = 2000;

export const useMapPopulationLiveRefresh = (refresh: () => void): void => {
  const pendingTimer = useRef<ReturnType<typeof setTimeout> | undefined>(
    undefined
  );

  const handleEvent = (): void => {
    if (pendingTimer.current !== undefined) {
      return;
    }

    pendingTimer.current = setTimeout(() => {
      pendingTimer.current = undefined;
      refresh();
    }, Math.random() * MAX_REFRESH_JITTER_MS);
  };

  useWebsocket<MapPopulationUpdatedEventDefinition>({
    url: MapPopulationWebsocketEvents.CHANNEL,
    params: {},
    type: ChannelType.PUBLIC,
    channelName: MapPopulationWebsocketEvents.UPDATED,
    onEvent: handleEvent,
  });

  useEffect(() => {
    return () => {
      clearTimeout(pendingTimer.current);
    };
  }, []);
};
