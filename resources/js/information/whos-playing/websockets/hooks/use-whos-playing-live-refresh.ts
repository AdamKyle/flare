import { useEffect, useRef } from 'react';

import { WhosPlayingStatisticsUpdatedEventDefinition } from '../definitions/whos-playing-statistics-updated-event-definition';
import { WhosPlayingWebsocketEvents } from '../enums/whos-playing-websocket-events';

import { ChannelType } from 'websockets/enums/channel-type';
import { useWebsocket } from 'websockets/hooks/use-websocket';

const REFRESH_DELAY_MS = 500;

export const useWhosPlayingLiveRefresh = (refresh: () => void): void => {
  const debounceTimer = useRef<ReturnType<typeof setTimeout> | undefined>(
    undefined
  );

  const handleEvent = (): void => {
    clearTimeout(debounceTimer.current);
    debounceTimer.current = setTimeout(refresh, REFRESH_DELAY_MS);
  };

  useWebsocket<WhosPlayingStatisticsUpdatedEventDefinition>({
    url: WhosPlayingWebsocketEvents.CHANNEL,
    params: {},
    type: ChannelType.PUBLIC,
    channelName: WhosPlayingWebsocketEvents.UPDATED,
    onEvent: handleEvent,
  });

  useEffect(() => {
    return () => {
      clearTimeout(debounceTimer.current);
    };
  }, []);
};
