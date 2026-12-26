import { isEmpty } from 'lodash';
import React from 'react';

import CoordinatesDropDownProps from './types/coordinates-drop-down-props';

import Dropdown from 'ui/drop-down/drop-down';
import { DropdownItem } from 'ui/drop-down/types/drop-down-item';

const CoordinatesDropDown = ({
  coordinates,
  default_position,
  on_select,
  on_clear,
  aria_labelled_by,
}: CoordinatesDropDownProps) => {
  if (isEmpty(coordinates)) {
    return null;
  }

  const coordinateOptions = coordinates.map((coordinate) => {
    return {
      label: coordinate.toString(),
      value: coordinate,
    };
  });

  const handleSelection = (selectedCoordinate: DropdownItem) => {
    on_select(selectedCoordinate);
  };

  return (
    <Dropdown
      items={coordinateOptions}
      on_select={handleSelection}
      on_clear={on_clear}
      selection_placeholder={'Select a coordinate'}
      pre_selected_item={default_position}
      aria_labelled_by={aria_labelled_by}
    />
  );
};

export default CoordinatesDropDown;
