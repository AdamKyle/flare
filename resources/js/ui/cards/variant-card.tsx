import clsx from 'clsx';
import React, { ReactNode } from 'react';

import VariantCardProps from './types/variant-card-props';
import {
  baseStyles,
  interactiveBaseStyles,
} from '../../game/reusable-components/cards/styles/variant-card/base-styles';
import {
  interactiveVariantStyles,
  layoutVariantStyles,
  sizeVariantStyles,
  variantStyles,
} from '../../game/reusable-components/cards/styles/variant-card/variant-styles';

const VariantCard = ({
  variant,
  aria_label: ariaLabel,
  aria_describedby: ariaDescribedBy,
  data_guide_target: dataGuideTarget,
  children,
  on_click: onClick,
}: VariantCardProps): ReactNode => {
  const cardStyles = clsx(
    baseStyles(),
    layoutVariantStyles(variant),
    sizeVariantStyles(variant),
    variantStyles(variant)
  );

  if (onClick) {
    return (
      <button
        type="button"
        onClick={onClick}
        aria-label={ariaLabel}
        aria-describedby={ariaDescribedBy}
        data-guide-target={dataGuideTarget}
        className={clsx(
          cardStyles,
          interactiveBaseStyles(),
          interactiveVariantStyles(variant)
        )}
      >
        {children}
      </button>
    );
  }

  return (
    <article
      aria-label={ariaLabel}
      aria-describedby={ariaDescribedBy}
      data-guide-target={dataGuideTarget}
      className={cardStyles}
    >
      {children}
    </article>
  );
};

export default VariantCard;
