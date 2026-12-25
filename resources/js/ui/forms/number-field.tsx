import React, { ChangeEvent, ReactNode } from 'react';

import FieldWrapper from 'ui/forms/field-wrapper';
import NumberFieldProps from 'ui/forms/types/number-field-props';

const NumberField = ({
  id,
  label,
  value,
  on_change,
  required,
  description,
  error,
  disabled,
  min,
  max,
  placeholder,
}: NumberFieldProps): ReactNode => {
  const handleValueChange = (event: ChangeEvent<HTMLInputElement>) => {
    on_change(event.target.value);
  };

  return (
    <FieldWrapper
      id={id}
      label={label}
      required={required}
      description={description}
      error={error}
    >
      {(describedBy) => (
        <input
          id={id}
          type="number"
          inputMode="numeric"
          value={value}
          min={min}
          max={max}
          placeholder={placeholder}
          disabled={disabled}
          required={required}
          aria-describedby={describedBy}
          aria-invalid={!!error}
          onChange={handleValueChange}
          className="focus:ring-danube-500 w-full rounded-sm border border-gray-500 bg-white p-2 text-gray-900 focus:ring-2 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
        />
      )}
    </FieldWrapper>
  );
};

export default NumberField;
