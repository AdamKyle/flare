import clsx from 'clsx';
import React, { ReactNode } from 'react';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import { baseStyles } from 'ui/buttons/styles/button/base-styles';
import { variantStyles } from 'ui/buttons/styles/button/variant-styles';
import ContainerProps from 'ui/container/types/container-props';
import Separator from 'ui/separator/separator';

const ContainerWithTitle = (props: ContainerProps): ReactNode => {
  const actionLabel = props.action_button_label ?? 'Close';
  const actionVariant = props.action_button_variant ?? ButtonVariant.DANGER;
  const TitleTag = props.is_page_title ? 'h1' : 'h3';

  const renderAction = (): ReactNode => {
    if (props.action_href !== undefined) {
      return (
        <a
          href={props.action_href}
          className={clsx(baseStyles(), variantStyles(actionVariant))}
          data-guide-target={props.close_button_data_guide_target}
        >
          {actionLabel}
        </a>
      );
    }

    return (
      <Button
        on_click={props.manageSectionVisibility}
        label={actionLabel}
        variant={actionVariant}
        data_guide_target={props.close_button_data_guide_target}
      />
    );
  };

  return (
    <div className="mx-auto mt-4 w-full sm:px-2 lg:w-[min(100%-2rem,90rem)]">
      <div className="mb-4 flex items-center justify-between px-2 lg:px-0">
        <TitleTag className="flex items-center text-xl text-gray-800 dark:text-gray-300">
          {props.title}
        </TitleTag>
        <div>{renderAction()}</div>
      </div>

      <Separator />
      {props.children}
    </div>
  );
};

export default ContainerWithTitle;
