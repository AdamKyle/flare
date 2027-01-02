import AnnouncementMessageDefinition from '../../../../../api-definitions/chat/annoucement-message-definition';

export default interface ChatEventsProps {
  announcements: AnnouncementMessageDefinition[];
  on_open_announcement: (announcementId: number | null) => void;
  on_open_donations: () => void;
}
