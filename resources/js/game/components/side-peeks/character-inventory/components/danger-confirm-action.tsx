import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import {
  dangerConfirmHeadingStyles,
  dangerConfirmTextStyles,
} from './styles/danger-confirm-styles';
import DangerConfirmActionProps from './types/danger-confirm-action-props';

import ActionBox from 'ui/action-boxes/action-box';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const DangerConfirmAction = ({
  button_label,
  warning,
  is_loading,
  error_message,
  on_confirm,
}: DangerConfirmActionProps): ReactNode => {
  const [isConfirming, setIsConfirming] = useState(false);

  const handleOpenConfirmation = (): void => {
    setIsConfirming(true);
  };

  const handleCloseConfirmation = (): void => {
    setIsConfirming(false);
  };

  const renderConfirmation = (): ReactNode => {
    if (!isConfirming) {
      return null;
    }

    return (
      <ActionBox
        variant={ActionBoxVariant.DANGER}
        on_submit={on_confirm}
        on_close={handleCloseConfirmation}
        additional_css="my-2"
        is_loading={is_loading}
      >
        <h4 className={dangerConfirmHeadingStyles}>Are you sure?</h4>
        <p className={dangerConfirmTextStyles}>{warning}</p>
      </ActionBox>
    );
  };

  const renderError = (): ReactNode => {
    if (error_message === null) {
      return null;
    }

    return <ApiErrorAlert apiError={error_message} />;
  };

  return (
    <div className="flex flex-col gap-2">
      <Button
        label={button_label}
        variant={ButtonVariant.DANGER}
        on_click={handleOpenConfirmation}
        disabled={isConfirming}
      />
      {renderConfirmation()}
      {renderError()}
    </div>
  );
};

export default DangerConfirmAction;
