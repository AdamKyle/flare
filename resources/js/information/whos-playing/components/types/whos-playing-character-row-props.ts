import WhosPlayingCharacterDefinition from '../../api/definitions/whos-playing-character-definition';
import { WhosPlayingPresenceStatus } from '../../enums/whos-playing-presence-status';

export default interface WhosPlayingCharacterRowProps {
  character: WhosPlayingCharacterDefinition;
  duration_label: string;
  presence_status: WhosPlayingPresenceStatus | null;
  active_ago: string;
}
