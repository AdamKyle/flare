import { PresenceStatus } from '../enums/presence-status';

export default interface PresenceBadgeProps {
  status: PresenceStatus;
  is_on_light_surface?: boolean;
}
