import { match } from 'ts-pattern';

import CharacterGemBagSlotDefinition from '../../../../../api-definitions/gems/character-gem-bag-slot-definition';
import { CardVariant } from '../../../../../reusable-components/cards/enums/variant-card-variant';

export const resolveGemSlotCardVariant = (
  gem: CharacterGemBagSlotDefinition
): CardVariant =>
  match(gem)
    .with({ tier: 2 }, () => CardVariant.GEM_SLOT_TIER_TWO)
    .with({ tier: 3 }, () => CardVariant.GEM_SLOT_TIER_THREE)
    .with({ tier: 4 }, () => CardVariant.GEM_SLOT_TIER_FOUR)
    .otherwise(() => CardVariant.GEM_SLOT_DEFAULT);
