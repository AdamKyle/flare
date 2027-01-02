import React, { ReactNode } from 'react';

import ChatEventsProps from './types/chat-events-props';
import AnnouncementMessageDefinition from '../../../../api-definitions/chat/annoucement-message-definition';
import AnnouncementCard from '../../../announcements/announcement-card';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';
import EmptyState from 'ui/empty-state/empty-state';

const ChatEvents = ({
  announcements,
  on_open_announcement,
  on_open_donations,
}: ChatEventsProps): ReactNode => {
  const renderAnnouncement = (announcement: AnnouncementMessageDefinition) => (
    <AnnouncementCard
      key={announcement.id}
      announcement={announcement}
      on_click_announcement={on_open_announcement}
    />
  );

  const renderAnnouncements = (): ReactNode => {
    if (announcements.length === 0) {
      return (
        <EmptyState
          icon_class="far fa-calendar-alt"
          title="No events right now"
          text="Game announcements for running events will show here."
        />
      );
    }

    return announcements.map(renderAnnouncement);
  };

  return (
    <div className="mx-auto my-4 w-full lg:w-3/4">
      {renderAnnouncements()}
      <div className="mt-2 flex justify-center">
        <LinkButton
          label="Tlessa needs your help: donate"
          on_click={on_open_donations}
          variant={ButtonVariant.READABLE_LINK}
        />
      </div>
    </div>
  );
};

export default ChatEvents;
