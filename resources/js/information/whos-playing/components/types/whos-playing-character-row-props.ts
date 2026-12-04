import { PresenceStatus } from '../../../../game/reusable-components/presence/enums/presence-status';
import WhosPlayingCharacterDefinition from '../../api/definitions/whos-playing-character-definition';

export default interface WhosPlayingCharacterRowProps {
  character: WhosPlayingCharacterDefinition;
  duration_label: string;
  presence_status: PresenceStatus | null;
  active_ago: string;
}
