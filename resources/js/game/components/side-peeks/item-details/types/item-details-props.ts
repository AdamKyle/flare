import SidePeekProps from 'ui/side-peek/types/side-peek-props';

export default interface ItemDetailsProps extends SidePeekProps {
  item_id: number;
  show_name?: boolean;
}
