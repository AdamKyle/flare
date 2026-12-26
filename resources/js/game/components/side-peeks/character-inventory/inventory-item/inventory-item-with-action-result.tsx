import React, { useEffect, useRef, useState } from 'react';

import InventoryItem from './inventory-item';
import InventoryItemWithActionResultProps from './types/inventory-item-with-action-result-props';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';

const InventoryItemWithActionResult = ({
  slot_id,
  character_id,
}: InventoryItemWithActionResultProps) => {
  const [successMessage, setSuccessMessage] = useState<string | null>(null);

  const successMessageRef = useRef<HTMLDivElement>(null);

  const hasSuccessMessage = successMessage !== null;

  const handleItemActionSuccess = (message: string): void => {
    setSuccessMessage(message);
  };

  useEffect(() => {
    if (!hasSuccessMessage) {
      return;
    }

    successMessageRef.current?.focus();
  }, [hasSuccessMessage]);

  if (hasSuccessMessage) {
    return (
      <div ref={successMessageRef} tabIndex={-1} className="px-4">
        <Alert variant={AlertVariant.SUCCESS}>{successMessage}</Alert>
      </div>
    );
  }

  return (
    <InventoryItem
      slot_id={slot_id}
      character_id={character_id}
      on_action={handleItemActionSuccess}
    />
  );
};

export default InventoryItemWithActionResult;
