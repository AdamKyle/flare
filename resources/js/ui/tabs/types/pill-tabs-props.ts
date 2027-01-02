import { PillTabsAlignment } from 'ui/tabs/enums/pill-tabs-alignment';
import { PillTabsOverflow } from 'ui/tabs/enums/pill-tabs-overflow';
import { TabTupleFromProps } from 'ui/tabs/types/tab-item';

export default interface PillTabsProps<PTuple extends readonly object[]> {
  tabs: Readonly<TabTupleFromProps<PTuple>>;
  ariaLabel?: string;
  initialIndex?: number;
  activeIndex?: number;
  additional_css?: string;
  additional_tab_css?: string;
  additional_panels_css?: string;
  additional_panel_css?: string;
  onActiveIndexChange?: (index: number) => void;
  alignment?: PillTabsAlignment;
  overflow?: PillTabsOverflow;
  keep_panels_mounted?: boolean;
  compact_icon_spacers?: boolean;
}
