export default interface UseOpenItemDetailsSidePeekDefinition {
  openItemDetails: (
    itemId: number,
    title: string,
    titleClassName?: string
  ) => void;
}
