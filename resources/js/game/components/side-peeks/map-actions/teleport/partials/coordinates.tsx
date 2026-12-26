import React, { useEffect, useState } from 'react';

import CoordinatesDropDown from './coordinates-drop-down';
import CoordinatesProps from './types/coordinates-props';
import { CoordinateTypes } from '../enums/coordinate-types';

import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

const X_COORDINATE_LABEL_ID = 'teleport-x-coordinate-label';
const Y_COORDINATE_LABEL_ID = 'teleport-y-coordinate-label';

const Coordinates = ({
  coordinates,
  x,
  y,
  on_select_coordinates,
  on_clear_coordinates,
}: CoordinatesProps) => {
  const [selectedCoordinates, setSelectedCoordinates] = useState({
    x: x,
    y: y,
  });

  const [updateParent, setUpdateParent] = useState(false);

  const getPreSelectedCoordinate = (coordinate: number) => {
    return {
      label: coordinate.toString(),
      value: coordinate,
    };
  };

  const resolveCoordinate = (value: DropdownItem['value']): number => {
    if (typeof value === 'number') {
      return value;
    }

    return parseInt(value, 10);
  };

  const onSelectXCoordinate = (selectedValue: DropdownItem) => {
    setSelectedCoordinates((prev) => ({
      x: resolveCoordinate(selectedValue.value),
      y: prev.y,
    }));

    setUpdateParent((prevValue) => !prevValue);
  };

  const onSelectYCoordinate = (selectedValue: DropdownItem) => {
    setSelectedCoordinates((prev) => ({
      x: prev.x,
      y: resolveCoordinate(selectedValue.value),
    }));

    setUpdateParent((prevValue) => !prevValue);
  };

  const onClearXCoordinate = () => {
    on_clear_coordinates(CoordinateTypes.X);
  };

  const onClearYCoordinate = () => {
    on_clear_coordinates(CoordinateTypes.Y);
  };

  useEffect(
    () => {
      on_select_coordinates(selectedCoordinates);
    },
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [updateParent]
  );

  useEffect(() => {
    setSelectedCoordinates({
      x: x,
      y: y,
    });
  }, [x, y]);

  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div className="grid gap-2">
        <span
          id={X_COORDINATE_LABEL_ID}
          className="text-sm font-semibold text-gray-700 dark:text-gray-300"
        >
          X Coordinate
        </span>
        <CoordinatesDropDown
          key={selectedCoordinates.x}
          aria_labelled_by={X_COORDINATE_LABEL_ID}
          coordinates={coordinates.x}
          default_position={getPreSelectedCoordinate(selectedCoordinates.x)}
          on_select={onSelectXCoordinate}
          on_clear={onClearXCoordinate}
        />
      </div>
      <div className="grid gap-2">
        <span
          id={Y_COORDINATE_LABEL_ID}
          className="text-sm font-semibold text-gray-700 dark:text-gray-300"
        >
          Y Coordinate
        </span>
        <CoordinatesDropDown
          key={selectedCoordinates.y}
          aria_labelled_by={Y_COORDINATE_LABEL_ID}
          coordinates={coordinates.y}
          default_position={getPreSelectedCoordinate(selectedCoordinates.y)}
          on_select={onSelectYCoordinate}
          on_clear={onClearYCoordinate}
        />
      </div>
    </div>
  );
};

export default Coordinates;
