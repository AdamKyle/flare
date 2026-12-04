import UseOpenMapPlayersSidePeekDefinition from './definitions/use-open-map-players-side-peek-definition';
import { SidePeekComponentRegistrationEnum } from '../../side-peeks/base/component-registration/side-peek-component-registration-enum';
import { SidePeek } from '../../side-peeks/base/event-types/side-peek';
import { useSidePeekEmitter } from '../../side-peeks/base/hooks/use-side-peek-emitter';

export const useOpenMapPlayersSidePeek =
  (): UseOpenMapPlayersSidePeekDefinition => {
    const sidePeekEmitter = useSidePeekEmitter();

    const openMapPlayers = (mapName: string) => {
      sidePeekEmitter.emit(
        SidePeek.SIDE_PEEK,
        SidePeekComponentRegistrationEnum.MAP_ACTIONS_MAP_PLAYERS,
        {
          is_open: true,
          title: 'Players on this map',
          map_name: mapName,
        }
      );
    };

    return {
      openMapPlayers,
    };
  };
