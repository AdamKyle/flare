export default interface UseManageGuideCardVisibilityDefinition {
  is_open: boolean;
  is_visible: boolean;
  is_guide_available: boolean;
  openGuideCard: () => void;
  closeGuideCard: () => void;
  toggleGuideCard: () => void;
}
