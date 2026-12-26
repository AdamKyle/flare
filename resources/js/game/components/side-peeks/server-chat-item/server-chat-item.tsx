import React from 'react';

import ServerChatItemProps from './types/server-chat-item-props';
import InventoryItemWithActionResult from '../character-inventory/inventory-item/inventory-item-with-action-result';

const ServerChatItem = ({ slot_id, character_id }: ServerChatItemProps) => {
  return (
    <InventoryItemWithActionResult
      slot_id={slot_id}
      character_id={character_id}
    />
  );
};

export default ServerChatItem;
