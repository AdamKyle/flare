import { capitalize } from 'lodash';
import React, { ReactNode } from 'react';

import { AttackTypes } from './enums/attack-types';
import { StatTypes } from './enums/stat-types';
import { useManageAttackDetailsBreakdown } from './hooks/use-manage-attack-details-breakdown';
import { useManageStatDetailsBreakdown } from './hooks/use-manage-stat-details-breakdown';
import CharacterSheetDetailsProps from './types/character-sheet-details-props';
import CharacterIdentity from '../../reusable-components/character/components/character-identity';
import CurrencyDisplay from '../../reusable-components/currency/currency-display';
import { CurrencyDisplayMode } from '../../reusable-components/currency/enums/currency-display-mode';
import { CurrencyType } from '../../reusable-components/currency/enums/currency-type';
import XpBar from '../../reusable-components/progress/xp-bar';
import { GuideTargets } from '../guide-quests/walkthrough/registry/guide-targets';
import { useOpenClassDetail } from '../side-peeks/game-data/hooks/use-open-class-detail';
import { useOpenRaceDetail } from '../side-peeks/game-data/hooks/use-open-race-detail';

import {
  formatNumberWithCommas,
  formatPercent,
  shortenNumber,
} from 'game-utils/format-number';

import Button from 'ui/buttons/button';
import ProgressButton from 'ui/buttons/button-progress';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import Separator from 'ui/separator/separator';

const CharacterSheetDetails = (
  props: CharacterSheetDetailsProps
): ReactNode => {
  const { openAttackDetails } = useManageAttackDetailsBreakdown();
  const { openStatDetails } = useManageStatDetailsBreakdown();
  const { openRaceDetail } = useOpenRaceDetail();
  const { openClassDetail } = useOpenClassDetail();

  const characterData = props.characterData;
  const inventoryCount = characterData.inventory_count;

  const characterInventorProgress =
    (inventoryCount.inventory_count / inventoryCount.inventory_max) * 100;

  return (
    <>
      <CharacterIdentity
        race_id={characterData.race_id}
        race_name={characterData.race}
        class_id={characterData.class_id}
        class_name={characterData.class}
        on_open_race={openRaceDetail}
        on_open_class={openClassDetail}
      />
      <Separator />
      <div
        className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-4"
        data-guide-target={GuideTargets.CHARACTER_SHEET_OVERVIEW}
      >
        <div>
          <Dl>
            <Dt>Character Name:</Dt>
            <Dd>{characterData.name}</Dd>
            <Dt>Level:</Dt>
            <Dd>
              {formatNumberWithCommas(characterData.level)} /{' '}
              {formatNumberWithCommas(characterData.max_level)}
            </Dd>
          </Dl>
        </div>
        <div>
          <Dl>
            <Dt>Gold:</Dt>
            <Dd>
              <CurrencyDisplay
                currency={CurrencyType.GOLD}
                amount={characterData.gold}
                display_mode={CurrencyDisplayMode.EXACT}
                show_label={false}
              />
            </Dd>
            <Dt>Gold Dust:</Dt>
            <Dd>
              <CurrencyDisplay
                currency={CurrencyType.GOLD_DUST}
                amount={characterData.gold_dust}
                display_mode={CurrencyDisplayMode.EXACT}
                show_label={false}
              />
            </Dd>
            <Dt>Shards:</Dt>
            <Dd>
              <CurrencyDisplay
                currency={CurrencyType.SHARDS}
                amount={characterData.shards}
                display_mode={CurrencyDisplayMode.EXACT}
                show_label={false}
              />
            </Dd>
            <Dt>Copper Coins:</Dt>
            <Dd>
              <CurrencyDisplay
                currency={CurrencyType.COPPER_COINS}
                amount={characterData.copper_coins}
                display_mode={CurrencyDisplayMode.EXACT}
                show_label={false}
              />
            </Dd>
          </Dl>
        </div>
        <div>
          <Dl>
            <Dt>
              <LinkButton
                label={'Health:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openAttackDetails(AttackTypes.HEALTH)}
                aria_label={'Health Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{formatNumberWithCommas(characterData.health)}</Dd>
            <Dt>
              <LinkButton
                label={'Weapon Damage:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openAttackDetails(AttackTypes.WEAPON)}
                aria_label={'Weapon Damage Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{formatNumberWithCommas(characterData.weapon_attack)}</Dd>
            <Dt>
              <LinkButton
                label={'Healing Amount:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openAttackDetails(AttackTypes.HEALING)}
                aria_label={'Healing Amount Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{formatNumberWithCommas(characterData.healing_amount)}</Dd>
            <Dt>
              <LinkButton
                label={'Spell Damage:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openAttackDetails(AttackTypes.SPELL_DAMAGE)}
                aria_label={'Spell Damage Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{formatNumberWithCommas(characterData.spell_damage)}</Dd>
            <Dt>
              <LinkButton
                label={'Ring Damage:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openAttackDetails(AttackTypes.RING_DAMAGE)}
                aria_label={'Ring Damage Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{formatNumberWithCommas(characterData.ring_damage)}</Dd>
            <Dt>
              <LinkButton
                label={'AC (Defence):'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openAttackDetails(AttackTypes.DEFENCE)}
                aria_label={'Armour Class (Defence) Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{formatNumberWithCommas(characterData.ac)}</Dd>
          </Dl>
        </div>
        <div>
          <Dl>
            <Dt>To Hit Stat:</Dt>
            <Dd>{capitalize(characterData.to_hit_stat)}</Dd>
            <Dt>Class Bonus:</Dt>
            <Dd>{(characterData.class_bonus_chance * 100).toFixed(2)}%</Dd>
          </Dl>
        </div>
      </div>
      <Separator />
      <div className="mx-auto my-6 w-full lg:w-3/4 xl:w-1/2">
        <XpBar current_xp={characterData.xp} max_xp={characterData.xp_next} />
      </div>
      <Separator />
      <div className="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
        <div>
          <Dl>
            <Dt>Raw STR:</Dt>
            <Dd>{formatNumberWithCommas(characterData.str_raw)}</Dd>
            <Dt>Raw DEX:</Dt>
            <Dd>{formatNumberWithCommas(characterData.dex_raw)}</Dd>
            <Dt>Raw INT:</Dt>
            <Dd>{formatNumberWithCommas(characterData.int_raw)}</Dd>
            <Dt>Raw DUR:</Dt>
            <Dd>{formatNumberWithCommas(characterData.dur_raw)}</Dd>
            <Dt>Raw AGI:</Dt>
            <Dd>{formatNumberWithCommas(characterData.agi_raw)}</Dd>
            <Dt>Raw CHR:</Dt>
            <Dd>{formatNumberWithCommas(characterData.chr_raw)}</Dd>
            <Dt>Raw FOCUS:</Dt>
            <Dd>{formatNumberWithCommas(characterData.focus_raw)}</Dd>
          </Dl>
          <h3 className="text-danube-700 dark:text-danube-300 mt-5">
            Resistances & Reductions
          </h3>
          <Separator />
          <p className="my-2">
            Resistances and reductions help against stronger enemies, allowing
            for quicker take downs. Specific enchantments will raise these.
          </p>
          <Dl>
            <Dt>Spell Evasion:</Dt>
            <Dd>
              {(characterData.resistance_info.data.spell_evasion * 100).toFixed(
                2
              )}
              %
            </Dd>
            <Dt>Affix Damage Reduction:</Dt>
            <Dd>
              {(
                characterData.resistance_info.data.affix_damage_reduction * 100
              ).toFixed(2)}
              %
            </Dd>
            <Dt>Enemy Healing Reduction:</Dt>
            <Dd>
              {(
                characterData.resistance_info.data.healing_reduction * 100
              ).toFixed(2)}
              %
            </Dd>
          </Dl>
        </div>
        <div>
          <Dl>
            <Dt>
              <LinkButton
                label={'Modded STR:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.STR)}
                aria_label={'Modded Str Link'}
                additional_css={'font-bold'}
                data_guide_target={GuideTargets.CHARACTER_MODIFIED_STAT}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.str_modded)}</Dd>
            <Dt>
              <LinkButton
                label={'Modded DEX:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.DEX)}
                aria_label={'Modded Dex Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.dex_modded)}</Dd>
            <Dt>
              <LinkButton
                label={'Modded INT:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.INT)}
                aria_label={'Modded Int Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.int_modded)}</Dd>
            <Dt>
              <LinkButton
                label={'Modded DUR:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.DUR)}
                aria_label={'Modded Dur Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.dur_modded)}</Dd>
            <Dt>
              <LinkButton
                label={'Modded AGI:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.AGI)}
                aria_label={'Modded Agi Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.agi_modded)}</Dd>
            <Dt>
              <LinkButton
                label={'Modded CHR:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.CHR)}
                aria_label={'Modded Chr Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.chr_modded)}</Dd>
            <Dt>
              <LinkButton
                label={'Modded FOCUS:'}
                variant={ButtonVariant.PRIMARY}
                on_click={() => openStatDetails(StatTypes.FOCUS)}
                aria_label={'Modded Focus Link'}
                additional_css={'font-bold'}
              />
            </Dt>
            <Dd>{shortenNumber(characterData.focus_modded)}</Dd>
          </Dl>
          <h3 className="text-danube-700 dark:text-danube-300 mt-5">
            Elemental Atonement
          </h3>
          <Separator />
          <p className="my-2">
            Gems boost elemental power, aiding in battles against stronger
            enemies, including raid bosses and weekly events.
          </p>
          <Dl>
            <Dt>Fire:</Dt>
            <Dd>
              {formatPercent(
                characterData.elemental_atonements.atonements.fire
              )}
            </Dd>
            <Dt>Ice:</Dt>
            <Dd>
              {formatPercent(characterData.elemental_atonements.atonements.ice)}
            </Dd>
            <Dt>Water:</Dt>
            <Dd>
              {formatPercent(
                characterData.elemental_atonements.atonements.water
              )}
            </Dd>
          </Dl>
          <h3 className="text-danube-700 dark:text-danube-300 mt-5">
            Elemental Penetration
          </h3>
          <Separator />
          <p className="my-2">
            Elemental Penetration reduces an enemy&apos;s matching elemental
            Atonement before that resistance is applied to your elemental Gem
            damage. Effective resistance cannot fall below 0%.
          </p>
          <Dl>
            <Dt>Fire:</Dt>
            <Dd>{formatPercent(characterData.elemental_penetration.fire)}</Dd>
            <Dt>Ice:</Dt>
            <Dd>{formatPercent(characterData.elemental_penetration.ice)}</Dd>
            <Dt>Water:</Dt>
            <Dd>{formatPercent(characterData.elemental_penetration.water)}</Dd>
          </Dl>
        </div>
        <div>
          <p className="my-2 text-sm text-gray-700 dark:text-gray-300">
            Each bag has its own limit. Your main inventory does not count quest
            items, alchemy items or gems.
          </p>
          <Dl>
            <Dt>Inventory:</Dt>
            <Dd>
              {formatNumberWithCommas(inventoryCount.inventory_count)} /{' '}
              {formatNumberWithCommas(inventoryCount.inventory_max)}
            </Dd>
            <Dt>Alchemy Bag:</Dt>
            <Dd>
              {formatNumberWithCommas(inventoryCount.alchemy_bag_count)} /{' '}
              {formatNumberWithCommas(inventoryCount.alchemy_bag_limit)}
            </Dd>
            <Dt>Gem Bag:</Dt>
            <Dd>
              {formatNumberWithCommas(inventoryCount.gem_bag_count)} /{' '}
              {formatNumberWithCommas(inventoryCount.gem_bag_limit)}
            </Dd>
            <Dt>Crafted Items Set:</Dt>
            <Dd>
              {formatNumberWithCommas(inventoryCount.crafted_items_set_count)} /{' '}
              {formatNumberWithCommas(inventoryCount.crafted_items_set_max)}
            </Dd>
            <Dt>Quest Items:</Dt>
            <Dd>Not counted</Dd>
          </Dl>
          <ProgressButton
            progress={characterInventorProgress}
            on_click={props.openCharacterInventory}
            label={`Manage Inventory (${inventoryCount.inventory_count}/${inventoryCount.inventory_max})`}
            variant={ButtonVariant.PRIMARY}
            additional_css="w-full my-2"
          />
          <Button
            on_click={props.openReincarnationSystem}
            label="Manage Reincarnation"
            variant={ButtonVariant.SUCCESS}
            additional_css="w-full my-2"
          />
          <Button
            on_click={props.openClassRanksSystem}
            label="Manage Class Ranks"
            variant={ButtonVariant.SUCCESS}
            additional_css="w-full my-2"
          />
          <Button
            on_click={props.openSkillsSystem}
            label="Manage Skills"
            variant={ButtonVariant.SUCCESS}
            additional_css="w-full my-2"
            data_guide_target={GuideTargets.CHARACTER_SKILLS}
          />
        </div>
      </div>
    </>
  );
};

export default CharacterSheetDetails;
