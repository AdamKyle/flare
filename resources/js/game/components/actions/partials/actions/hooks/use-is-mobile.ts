import { useEffect, useState } from 'react';

import { MOBILE_LAYOUT_MAX_WIDTH } from '../constants/mobile-layout-max-width';
import UseIsMobileDefinition from '../definitions/use-is-mobile-definition';

export const useIsMobile = (): UseIsMobileDefinition => {
  const [isMobile, setIsMobile] = useState<boolean>(false);

  useEffect(() => {
    const checkMobile = () =>
      setIsMobile(window.innerWidth <= MOBILE_LAYOUT_MAX_WIDTH);

    checkMobile();
    window.addEventListener('resize', checkMobile);

    return () => {
      window.removeEventListener('resize', checkMobile);
    };
  }, []);

  return {
    isMobile,
  };
};
