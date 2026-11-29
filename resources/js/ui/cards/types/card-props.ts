import { ReactNode } from 'react';

export default interface CardProps {
  children: ReactNode | ReactNode[];
  additional_css?: string;
  additional_inner_css?: string;
}
