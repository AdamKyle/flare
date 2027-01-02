import React, { ReactNode } from 'react';

import ChatEventsProps from './types/chat-events-props';
import AnnouncementMessageDefinition from '../../../../api-definitions/chat/annoucement-message-definition';
import AnnouncementCard from '../../../announcements/announcement-card';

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
      <p className="mt-2 text-center text-sm text-gray-700 dark:text-gray-300">
        <button
          type="button"
          onClick={on_open_donations}
          className="text-danube-800 hover:text-danube-700 focus-visible:ring-danube-400 dark:text-danube-200 dark:hover:text-danube-100 dark:focus-visible:ring-danube-200 rounded-sm underline focus:outline-none focus-visible:ring-2"
        >
          Tlessa needs your help: donate
        </button>
      </p>
    </div>
  );
};

export default ChatEvents;
