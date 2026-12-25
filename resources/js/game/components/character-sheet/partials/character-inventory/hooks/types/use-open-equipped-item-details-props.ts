export default interface UseOpenEquippedItemDetailsProps {
  character_id: number;
  is_set_equipped: boolean;
  on_equipment_changed: () => void;
}
