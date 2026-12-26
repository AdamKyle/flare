import React, { useRef } from 'react';

import InputProps from 'ui/input/types/input-props';

const Input = ({
  on_change,
  clearable,
  place_holder,
  value,
  default_value,
  disabled,
  id,
  aria_label,
  described_by,
  invalid,
  required,
}: InputProps) => {
  const inputRef = useRef<HTMLInputElement>(null);

  const handleClear = () => {
    if (!inputRef.current) {
      return;
    }

    inputRef.current.value = '';
    on_change('');
  };

  const handleTextChange = (event: React.ChangeEvent<HTMLInputElement>) => {
    on_change(event.target.value);
  };

  const placeHolder = place_holder ? place_holder : 'Type something ...';
  const fallbackAriaLabel = id ? undefined : 'Input field';
  const inputAriaLabel = aria_label ?? fallbackAriaLabel;
  const isControlled = value !== undefined;
  const inputValueProps = isControlled
    ? { value }
    : { defaultValue: default_value ?? '' };

  const renderClearableIcon = () => {
    if (!clearable) {
      return null;
    }

    return (
      <button
        type="button"
        onClick={handleClear}
        aria-label="Clear input"
        className="focus-visible:ring-danube-500 dark:focus-visible:ring-danube-300 absolute top-1/2 right-3 -translate-y-1/2 rounded text-gray-600 hover:text-gray-700 focus:outline-none focus-visible:ring-2 dark:text-gray-400 dark:hover:text-white"
        disabled={disabled}
      >
        <i className="fas fa-times" aria-hidden="true" />
      </button>
    );
  };

  return (
    <div className="relative w-full">
      <input
        ref={inputRef}
        id={id}
        type="text"
        onChange={handleTextChange}
        aria-label={inputAriaLabel}
        aria-describedby={described_by}
        aria-invalid={invalid}
        required={required}
        className="focus:ring-danube-500 dark:focus:ring-danube-300 w-full rounded-sm border border-gray-500 bg-white p-2 pr-10 text-gray-900 focus:ring-2 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
        placeholder={placeHolder}
        disabled={disabled}
        {...inputValueProps}
      />
      {renderClearableIcon()}
    </div>
  );
};

export default Input;
