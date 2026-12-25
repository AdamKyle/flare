export default interface SellGemsActionsProps {
  character_id: number;
  gem_bag_slot_id: number | null;
  gem_name: string | null;
  on_sold: (successMessage: string) => void;
}
