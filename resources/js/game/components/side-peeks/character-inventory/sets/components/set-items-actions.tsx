import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import SetItemsActionsProps from './types/set-items-actions-props';
import {
  dangerConfirmHeadingStyles,
  dangerConfirmTextStyles,
} from '../../components/styles/danger-confirm-styles';
import { useSetItemsActionApi } from '../api/hooks/use-set-items-action-api';
import { SetItemAction } from '../enums/set-item-action';
import {
  buildSetItemActionOptions,
  resolveSetItemAction,
} from '../utils/build-set-item-action-options';
import { resolveSetItemActionWarning } from '../utils/resolve-set-item-action-warning';

import ActionBox from 'ui/action-boxes/action-box';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';
import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

const SetItemsActions = ({
  character_id,
  selected_set,
  selected_slot_ids,
  on_success,
}: SetItemsActionsProps): ReactNode => {
  const [selectedAction, setSelectedAction] = useState<SetItemAction | null>(
    null
  );

  const handleActionSuccess = (successMessage: string): void => {
    setSelectedAction(null);
    on_success(successMessage);
  };

  const { loading, error, runSetItemsAction } = useSetItemsActionApi({
    character_id,
    on_success: handleActionSuccess,
  });

  const actionOptions = buildSetItemActionOptions(
    selected_set,
    selected_slot_ids.length > 0
  );

  const handleActionSelected = (option: DropdownItem): void => {
    setSelectedAction(resolveSetItemAction(option.value));
  };

  const handleConfirmAction = (): void => {
    if (selectedAction === null) {
      return;
    }

    void runSetItemsAction(
      selectedAction,
      selected_set.set_id,
      selected_slot_ids
    );
  };

  const handleCloseConfirmation = (): void => {
    setSelectedAction(null);
  };

  const renderConfirmation = (): ReactNode => {
    if (selectedAction === null) {
      return null;
    }

    return (
      <ActionBox
        variant={ActionBoxVariant.DANGER}
        on_submit={handleConfirmAction}
        on_close={handleCloseConfirmation}
        additional_css="my-4"
        is_loading={loading}
      >
        <h4 className={dangerConfirmHeadingStyles}>Are you sure?</h4>
        <p className={dangerConfirmTextStyles}>
          {resolveSetItemActionWarning(selectedAction)}
        </p>
      </ActionBox>
    );
  };

  const renderError = (): ReactNode => {
    if (error === null) {
      return null;
    }

    return <ApiErrorAlert apiError={error.message} />;
  };

  if (actionOptions.length === 0) {
    return null;
  }

  return (
    <div className="flex flex-col gap-2">
      <Dropdown
        items={actionOptions}
        on_select={handleActionSelected}
        selection_placeholder="Select an action"
        disabled={selectedAction !== null}
      />
      {renderConfirmation()}
      {renderError()}
    </div>
  );
};

export default SetItemsActions;
