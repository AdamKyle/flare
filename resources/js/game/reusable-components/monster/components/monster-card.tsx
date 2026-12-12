import React, { ReactNode } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import { isLocationType, LOCATION_TYPE_LABELS } from '../enums/location-type';
import MonsterCardProps from '../types/monster-card-props';

const resolveCategoryLabel = ({
  is_celestial_entity: isCelestialEntity,
  is_raid_boss: isRaidBoss,
  is_raid_monster: isRaidMonster,
  only_for_location_type: onlyForLocationType,
}: MonsterCardProps): string => {
  if (isCelestialEntity) {
    return 'Celestial';
  }

  if (isRaidBoss) {
    return 'Raid Boss';
  }

  if (isRaidMonster) {
    return 'Raid Monster';
  }

  if (onlyForLocationType !== null) {
    return isLocationType(onlyForLocationType)
      ? LOCATION_TYPE_LABELS[onlyForLocationType]
      : 'Special Location';
  }

  return 'Regular';
};

const MonsterCard = (props: MonsterCardProps): ReactNode => {
  const { monster_id: monsterId, name, on_open_monster: onOpenMonster } = props;
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.MONSTER);

  const handleOpenMonster = (): void => onOpenMonster(monsterId);

  return (
    <VariantCard
      variant={CardVariant.MONSTER}
      aria_label={`Open Monster details for ${name}`}
      on_click={handleOpenMonster}
    >
      <i
        className={`fas fa-skull text-2xl ${secondaryTextStyles}`}
        aria-hidden="true"
      />
      <div className="flex min-w-0 flex-col gap-1">
        <p className="font-medium break-words">{name}</p>
        <p className={`text-xs ${secondaryTextStyles}`}>
          {resolveCategoryLabel(props)}
        </p>
      </div>
    </VariantCard>
  );
};

export default MonsterCard;
