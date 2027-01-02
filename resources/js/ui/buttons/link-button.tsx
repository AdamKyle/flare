import clsx from 'clsx';
import React, { ReactNode } from 'react';

import { baseStyles } from './styles/link-buttons/base-styles';
import { variantStyles } from './styles/link-buttons/variant-styles';
import LinkButtonProps from './types/link-button-props';

const LinkButton = (props: LinkButtonProps): ReactNode => {
  const renderButtonText = () => {
    if (!props.is_external) {
      return props.label;
    }

    return (
      <>
        {props.label}
        <i className="fas fa-external-link-alt ml-2" aria-hidden="true"></i>
        <span className="sr-only">(external link)</span>
      </>
    );
  };

  return (
    <button
      type="button"
      onClick={props.on_click}
      className={clsx(
        baseStyles(),
        variantStyles(props.variant),
        props.additional_css
      )}
      disabled={props.disabled}
      aria-label={props.aria_label}
      aria-expanded={props.aria_expanded}
      role="button"
      data-guide-target={props.data_guide_target}
    >
      {renderButtonText()}
    </button>
  );
};

export default LinkButton;
