export default interface GuideQuestHandInButtonProps {
  handing_in: boolean;
  disabled: boolean;
  on_click: () => void;
  additional_css?: string;
}
