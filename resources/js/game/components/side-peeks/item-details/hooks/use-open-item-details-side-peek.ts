import UseOpenItemDetailsSidePeekDefinition from './definitions/use-open-item-details-side-peek-definition';
import { SidePeekComponentRegistrationEnum } from '../../base/component-registration/side-peek-component-registration-enum';
import { SidePeek } from '../../base/event-types/side-peek';
import { useSidePeekEmitter } from '../../base/hooks/use-side-peek-emitter';

export const useOpenItemDetailsSidePeek =
  (): UseOpenItemDetailsSidePeekDefinition => {
    const sidePeekEmitter = useSidePeekEmitter();

    const openItemDetails = (
      itemId: number,
      title: string,
      titleClassName?: string
    ) => {
      const isTitleTheItemName = titleClassName !== undefined;

      sidePeekEmitter.emit(
        SidePeek.SIDE_PEEK,
        SidePeekComponentRegistrationEnum.ITEM_DETAILS,
        {
          is_open: true,
          title,
          title_class_name: titleClassName,
          allow_clicking_outside: true,
          item_id: itemId,
          show_name: !isTitleTheItemName,
        }
      );
    };

    return { openItemDetails };
  };
