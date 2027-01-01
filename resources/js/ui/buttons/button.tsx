import clsx from 'clsx';
import React, { ReactNode } from 'react';

import { baseStyles } from './styles/button/base-styles';
import { variantStyles } from './styles/button/variant-styles';
import ButtonProps from './types/button-props';

const Button = (props: ButtonProps): ReactNode => {
  return (
    <button
      onClick={props.on_click}
      className={clsx(
        baseStyles(),
        variantStyles(props.variant),
        props.additional_css
      )}
      aria-label={props.aria_label || props.label}
      disabled={props.disabled}
      aria-busy={props.aria_busy}
      aria-describedby={props.aria_described_by}
      role="button"
      type={props.type ?? 'button'}
      data-guide-target={props.data_guide_target}
    >
      {props.label}
    </button>
  );
};

export default Button;
