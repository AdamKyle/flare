import React from 'react';

import ScreenBindingHostProps from './types/screen-binding-host-props';

const ScreenBindingHost = (props: ScreenBindingHostProps) => {
  const renderBindings = () => {
    if (props.bindings.length === 0) {
      return null;
    }

    return props.bindings.map((Bind, index) => <Bind key={index} />);
  };

  return <>{renderBindings()}</>;
};

export default ScreenBindingHost;
