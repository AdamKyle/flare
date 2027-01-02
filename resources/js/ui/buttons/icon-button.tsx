import clsx from 'clsx';
import React from 'react';

import { baseStyles } from './styles/button/base-styles';
import { variantStyles } from './styles/button/variant-styles';
import IconButtonProps from './types/icon-button-props';

const IconButton = ({
  on_click,
  icon,
  variant,
  label,
  disabled,
  additional_css,
  aria_label,
  aria_busy,
  aria_pressed,
  center_content,
  status_indicator,
  data_guide_target: dataGuideTarget,
  data_guide_target_complete: dataGuideTargetComplete,
}: IconButtonProps) => {
  const hasIcon = Boolean(icon);
  const accessibleLabel = aria_label || label || 'Icon Button';
  const guideTargetComplete = dataGuideTargetComplete ? 'true' : undefined;

  const renderIcon = () => {
    if (!icon) {
      return null;
    }

    return (
      <span className="inline-flex w-4 shrink-0 justify-center">{icon}</span>
    );
  };

  const renderLabel = () => {
    if (!label) {
      return null;
    }

    const labelClassName = clsx(
      'text-sm',
      center_content ? 'text-center' : 'text-left'
    );

    return <span className={labelClassName}>{label}</span>;
  };

  const renderContent = () => {
    const contentClassName = clsx(
      'flex items-center',
      hasIcon && 'gap-2',
      center_content && 'justify-center'
    );

    return (
      <div className={contentClassName}>
        {renderIcon()}
        {renderLabel()}
        {status_indicator}
      </div>
    );
  };

  return (
    <button
      onClick={on_click}
      className={clsx(
        baseStyles(),
        variantStyles(variant),
        'py-3',
        additional_css
      )}
      aria-label={accessibleLabel}
      disabled={disabled}
      aria-busy={aria_busy}
      aria-pressed={aria_pressed}
      role="button"
      type="button"
      data-guide-target={dataGuideTarget}
      data-guide-target-complete={guideTargetComplete}
    >
      {renderContent()}
    </button>
  );
};

export default IconButton;
