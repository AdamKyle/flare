import { PresenceStatus } from '../enums/presence-status';

export default interface PresenceDotProps {
  status: PresenceStatus | null;
  fallback_color_class_name?: string;
  is_on_light_surface?: boolean;
}
