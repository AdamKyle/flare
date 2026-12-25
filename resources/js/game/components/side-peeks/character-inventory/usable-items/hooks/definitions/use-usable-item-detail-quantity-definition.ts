export default interface UseUsableItemDetailQuantityDefinition {
  isQuantityMode: boolean;
  quantity: number;
  startQuantityMode: () => void;
  resetQuantity: () => void;
  changeQuantity: (value: string) => void;
}
