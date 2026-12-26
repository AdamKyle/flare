import React from 'react';

import ServerMessagesProps from './definitions/server-messages-props';
import ServerMessagesDefinition from '../../../../api-definitions/chat/server-messages-definition';
import { useGuideTarget } from '../../../guide-quests/walkthrough/hooks/use-guide-target';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { ServerMessageSource } from '../../enums/server-message-source';
import { useOpenItemDetails } from '../../hooks/use-open-item-details';
import { formatMessageTimestamp } from '../../utils/format-message-timestamp';

import { useGameData } from 'game-data/hooks/use-game-data';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';
import Card from 'ui/cards/card';

const buildServerMessageKey = (
  serverMessage: ServerMessagesDefinition
): string =>
  `${serverMessage.timeStamp}-${serverMessage.id ?? 'none'}-${serverMessage.message}`;

const ServerMessages = ({ server_messages }: ServerMessagesProps) => {
  const { openServerMessageItem, openServerMessageQuestItem } =
    useOpenItemDetails();
  const { characterId } = useGameData();
  const serverMessagesPanelGuideTarget = useGuideTarget(
    GuideTargets.SERVER_MESSAGES_PANEL
  );
  const serverMessageItemGuideTarget = useGuideTarget(
    GuideTargets.SERVER_MESSAGE_ITEM
  );
  const serverMessageQuestItemGuideTarget = useGuideTarget(
    GuideTargets.SERVER_MESSAGE_QUEST_ITEM
  );

  const renderTimestamp = (serverMessage: ServerMessagesDefinition) => {
    return (
      <time
        dateTime={serverMessage.timeStamp}
        className="mr-2 text-xs text-gray-400 dark:text-gray-500"
      >
        {formatMessageTimestamp(serverMessage.timeStamp)}
      </time>
    );
  };

  const renderMessageContent = (serverMessage: ServerMessagesDefinition) => {
    const slotId = serverMessage.id;

    if (slotId === null) {
      return serverMessage.message;
    }

    const isQuestItem = serverMessage.source === ServerMessageSource.QUEST_ITEM;
    const guideTarget = isQuestItem
      ? serverMessageQuestItemGuideTarget
      : serverMessageItemGuideTarget;
    const openItem = isQuestItem
      ? openServerMessageQuestItem
      : openServerMessageItem;

    return (
      <span {...guideTarget}>
        <LinkButton
          label={serverMessage.message}
          variant={ButtonVariant.SERVER_MESSAGE_LINK}
          on_click={() => openItem(characterId, slotId)}
        />
      </span>
    );
  };

  const renderMessage = (serverMessage: ServerMessagesDefinition) => {
    const isFactionBonus =
      serverMessage.message.startsWith('You gained additional ') &&
      serverMessage.message.includes(
        'faction points for the current guide quest.'
      );

    return (
      <li
        key={buildServerMessageKey(serverMessage)}
        data-guide-target={
          isFactionBonus ? GuideTargets.SERVER_MESSAGE_FACTION_BONUS : undefined
        }
      >
        {renderTimestamp(serverMessage)}
        <span className="font-bold">{renderMessageContent(serverMessage)}</span>
      </li>
    );
  };

  return (
    <div
      className="mx-auto my-4 w-full lg:w-3/4"
      {...serverMessagesPanelGuideTarget}
    >
      <Card>
        <div className="text-wisp-pink-200 dark:text-wisp-pink-400 h-96 w-full overflow-y-auto rounded-md bg-gray-700 p-2 dark:bg-gray-800">
          <ul className="space-y-2">{server_messages.map(renderMessage)}</ul>
        </div>
      </Card>
    </div>
  );
};

export default ServerMessages;
