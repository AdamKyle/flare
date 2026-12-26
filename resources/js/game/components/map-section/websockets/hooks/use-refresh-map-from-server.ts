import UseRefreshMapFromServerParams from './definitions/use-refresh-map-from-server-params';
import { useEmitMapRefresh } from '../../../side-peeks/map-actions/traverse/hooks/use-emit-map-refresh';
import { WebSocketChannels } from '../enums/web-socket-channels';
import { WebsocketEventNames } from '../enums/websocket-event-names';

import { ChannelType } from 'websockets/enums/channel-type';
import { useWebsocket } from 'websockets/hooks/use-websocket';

export const useRefreshMapFromServer = ({
  characterData,
}: UseRefreshMapFromServerParams) => {
  const { emitShouldRefreshMap } = useEmitMapRefresh();

  const userId = characterData?.user_id || 0;

  const handleRefreshMap = () => {
    emitShouldRefreshMap(true);
  };

  useWebsocket({
    url: WebSocketChannels.REFRESH_CHARACTER_MAP,
    params: {
      userId,
    },
    type: ChannelType.PRIVATE,
    channelName: WebsocketEventNames.REFRESH_CHARACTER_MAP,
    onEvent: handleRefreshMap,
    enabled: userId > 0,
  });
};
