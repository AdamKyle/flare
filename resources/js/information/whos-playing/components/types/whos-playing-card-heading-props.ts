import { ReactNode } from 'react';

export default interface WhosPlayingCardHeadingProps {
  id: string;
  title: string;
  subtitle?: string;
  accessory?: ReactNode;
}
