import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { FormEvent, ReactNode, useState } from 'react';

import RenameSetFormProps from './types/rename-set-form-props';
import { validateSetName } from '../utils/validate-set-name';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Input from 'ui/input/input';

const RENAME_SET_INPUT_ID = 'rename-set-name';
const RENAME_SET_ERROR_ID = 'rename-set-name-error';

const RenameSetForm = ({
  current_name,
  is_saving,
  server_error,
  on_save,
  on_cancel,
}: RenameSetFormProps): ReactNode => {
  const [setName, setSetName] = useState(current_name);
  const [fieldError, setFieldError] = useState<string | null>(null);

  const hasFieldError = fieldError !== null;

  const handleNameChange = (value: string): void => {
    setSetName(value);
  };

  const handleSubmit = (event: FormEvent<HTMLFormElement>): void => {
    event.preventDefault();

    const validationError = validateSetName(setName);

    setFieldError(validationError);

    if (validationError !== null) {
      document.getElementById(RENAME_SET_INPUT_ID)?.focus();

      return;
    }

    on_save(setName.trim());
  };

  const renderFieldError = (): ReactNode => {
    if (!hasFieldError) {
      return null;
    }

    return (
      <p
        id={RENAME_SET_ERROR_ID}
        role="alert"
        className="text-sm text-rose-700 dark:text-rose-300"
      >
        {fieldError}
      </p>
    );
  };

  const renderServerError = (): ReactNode => {
    if (server_error === null) {
      return null;
    }

    return <ApiErrorAlert apiError={server_error} />;
  };

  return (
    <form className="flex flex-col gap-2" onSubmit={handleSubmit}>
      <label
        htmlFor={RENAME_SET_INPUT_ID}
        className="text-sm font-medium text-gray-900 dark:text-gray-100"
      >
        New set name (5 to 30 characters)
      </label>
      <Input
        id={RENAME_SET_INPUT_ID}
        on_change={handleNameChange}
        default_value={current_name}
        place_holder="Set name"
        described_by={hasFieldError ? RENAME_SET_ERROR_ID : undefined}
        invalid={hasFieldError}
        required
        disabled={is_saving}
      />
      {renderFieldError()}
      {renderServerError()}
      <div className="flex flex-col gap-2 sm:flex-row">
        <Button
          label={is_saving ? 'Saving...' : 'Save Name'}
          variant={ButtonVariant.SUCCESS}
          type="submit"
          disabled={is_saving}
          aria_busy={is_saving}
        />
        <Button
          label="Cancel"
          variant={ButtonVariant.DANGER}
          on_click={on_cancel}
          disabled={is_saving}
        />
      </div>
    </form>
  );
};

export default RenameSetForm;
