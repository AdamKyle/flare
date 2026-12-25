export default interface UseOpenCharacterSetsProps {
  character_id: number;
  has_equipped_items?: boolean;
  is_set_equipped?: boolean;
  on_equipment_changed?: () => void;
}
