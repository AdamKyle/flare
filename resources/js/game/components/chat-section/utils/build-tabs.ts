import { GuideTargets } from '../../guide-quests/walkthrough/registry/guide-targets';
import ChatEventsProps from '../components/events/types/chat-events-props';
import ExplorationMessageProps from '../components/exploration-messages/definitions/exploration-message-props';
import MessagesProps from '../components/messages/definitions/message-props';
import ServerMessagesProps from '../components/server-messages/definitions/server-messages-props';

import {
  ComponentFromProps,
  TabItemPresentation,
  TabTupleFromProps,
} from 'ui/tabs/types/tab-item';

interface BuildTabsParams {
  chatComponent: ComponentFromProps<MessagesProps>;
  serverComponent: ComponentFromProps<ServerMessagesProps>;
  explorationComponent: ComponentFromProps<ExplorationMessageProps>;
  eventsComponent: ComponentFromProps<ChatEventsProps>;
  bellIconClass: string;
  bellIconStyles: string;
  chatProps: MessagesProps;
  serverProps: ServerMessagesProps;
  explorationProps: ExplorationMessageProps;
  eventsProps: ChatEventsProps;
  unreadServer: boolean;
  unreadExploration: boolean;
  unreadEvents: boolean;
}

const markUnread = <T extends TabItemPresentation>(
  tab: T,
  isUnread: boolean,
  bellIconClass: string,
  bellIconStyles: string
): T => {
  if (!isUnread) {
    return tab;
  }

  return { ...tab, activity_icon: bellIconClass, icon_styles: bellIconStyles };
};

const buildTabs = (
  params: BuildTabsParams
): Readonly<
  TabTupleFromProps<
    [
      MessagesProps,
      ServerMessagesProps,
      ExplorationMessageProps,
      ChatEventsProps,
    ]
  >
> => {
  const chatTab = {
    label: 'Chat',
    component: params.chatComponent,
    props: params.chatProps,
  };

  const serverTab = markUnread(
    {
      label: 'Server Messages',
      component: params.serverComponent,
      props: params.serverProps,
      data_guide_target: GuideTargets.SERVER_MESSAGES_TAB,
    },
    params.unreadServer,
    params.bellIconClass,
    params.bellIconStyles
  );

  const explorationTab = markUnread(
    {
      label: 'Exploration',
      component: params.explorationComponent,
      props: params.explorationProps,
      data_guide_target: GuideTargets.EXPLORATION_MESSAGES_TAB,
    },
    params.unreadExploration,
    params.bellIconClass,
    params.bellIconStyles
  );

  const eventsTab = markUnread(
    {
      label: 'Events',
      component: params.eventsComponent,
      props: params.eventsProps,
    },
    params.unreadEvents,
    params.bellIconClass,
    params.bellIconStyles
  );

  return [chatTab, serverTab, explorationTab, eventsTab] as const;
};

export default buildTabs;
