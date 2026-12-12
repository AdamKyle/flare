import React, { ReactNode } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import NpcCardProps from '../types/npc-card-props';

const NpcCard = ({
  npc_id: npcId,
  name,
  type_label: typeLabel,
  x,
  y,
  game_map_name: gameMapName,
  on_open_npc: onOpenNpc,
}: NpcCardProps): ReactNode => {
  const ariaLabel = onOpenNpc ? `Open NPC details for ${name}` : name;
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.NPC);

  const hasCoordinates = typeof x === 'number' && typeof y === 'number';
  const coordinatesLabel = `X ${x}, Y ${y}`;
  const hasMeta = Boolean(typeLabel) || hasCoordinates || Boolean(gameMapName);

  const handleOpenNpc = onOpenNpc ? () => onOpenNpc(npcId) : undefined;

  const renderMeta = (): ReactNode => {
    if (!hasMeta) {
      return null;
    }

    return (
      <div className={`flex flex-col gap-0.5 text-xs ${secondaryTextStyles}`}>
        {typeLabel && <span>{typeLabel}</span>}
        {hasCoordinates && <span>{coordinatesLabel}</span>}
        {gameMapName && <span>Map: {gameMapName}</span>}
      </div>
    );
  };

  return (
    <VariantCard
      variant={CardVariant.NPC}
      aria_label={ariaLabel}
      on_click={handleOpenNpc}
    >
      <i
        className={`fas fa-user text-2xl ${secondaryTextStyles}`}
        aria-hidden="true"
      />
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        {renderMeta()}
      </div>
    </VariantCard>
  );
};

export default NpcCard;
