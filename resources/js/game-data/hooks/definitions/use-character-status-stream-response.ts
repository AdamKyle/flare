import ActiveAutomationDefinition from 'game-data/api-data-definitions/character/active-automation-definition';
import AutomationRestrictionsDefinition from 'game-data/api-data-definitions/character/automation-restrictions-definition';

interface CharacterStatusesDefinition {
  is_dead: boolean;
  can_attack: boolean;
  can_attack_again_at: number;
  is_automation_running: boolean;
  is_faction_loyalty_automation_running: boolean;
  is_delve_running: boolean;
  is_delve_visible: boolean;
  is_at_delve_location: boolean;
  can_set_delve_pack: boolean;
  active_automation: ActiveAutomationDefinition | null;
  automation_restrictions: AutomationRestrictionsDefinition;
  automation_completed_at: number;
}

export default interface UseCharacterStatusStreamResponse {
  characterStatuses: CharacterStatusesDefinition;
}
