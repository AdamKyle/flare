export default interface GuideQuestLinkButtonProps {
  label: string;
  on_click: () => void;
  aria_label?: string;
  aria_expanded?: boolean;
  disabled?: boolean;
}
