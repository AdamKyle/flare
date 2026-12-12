import React, { ReactNode } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import LocationCardProps from '../types/location-card-props';

const LocationCard = ({
  location_id: locationId,
  name,
  type_label: typeLabel,
  x,
  y,
  game_map_name: gameMapName,
  on_open_location: onOpenLocation,
}: LocationCardProps): ReactNode => {
  const ariaLabel = onOpenLocation ? `Open Location details for ${name}` : name;
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.LOCATION);

  const hasCoordinates = typeof x === 'number' && typeof y === 'number';
  const coordinatesLabel = `X ${x}, Y ${y}`;
  const hasMeta = Boolean(typeLabel) || hasCoordinates || Boolean(gameMapName);

  const handleOpenLocation = onOpenLocation
    ? () => onOpenLocation(locationId)
    : undefined;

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
      variant={CardVariant.LOCATION}
      aria_label={ariaLabel}
      on_click={handleOpenLocation}
    >
      <i
        className={`fas fa-map-marker-alt text-2xl ${secondaryTextStyles}`}
        aria-hidden="true"
      />
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        {renderMeta()}
      </div>
    </VariantCard>
  );
};

export default LocationCard;
