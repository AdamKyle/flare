import AnnouncementMessageDefinition from '../../../game/api-definitions/chat/annoucement-message-definition';

import UseDeleteAnnouncementStreamResponse from 'game-data/hooks/definitions/use-delete-announcement-stream-response';

export default interface AnnouncementsUpdateWireProps {
  onEvent: (data: AnnouncementMessageDefinition) => void;
  onDeleteEvent: (data: UseDeleteAnnouncementStreamResponse) => void;
}
