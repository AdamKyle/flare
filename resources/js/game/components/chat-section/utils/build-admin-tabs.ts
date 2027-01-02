import ChatEventsProps from '../components/events/types/chat-events-props';
import MessagesProps from '../components/messages/definitions/message-props';

import { ComponentFromProps, TabTupleFromProps } from 'ui/tabs/types/tab-item';

interface BuildAdminTabsParams {
  chatComponent: ComponentFromProps<MessagesProps>;
  eventsComponent: ComponentFromProps<ChatEventsProps>;
  chatProps: MessagesProps;
  eventsProps: ChatEventsProps;
}

const buildAdminTabs = (
  params: BuildAdminTabsParams
): Readonly<TabTupleFromProps<[MessagesProps, ChatEventsProps]>> =>
  [
    {
      label: 'Chat',
      component: params.chatComponent,
      props: params.chatProps,
    },
    {
      label: 'Events',
      component: params.eventsComponent,
      props: params.eventsProps,
    },
  ] as const;

export default buildAdminTabs;
