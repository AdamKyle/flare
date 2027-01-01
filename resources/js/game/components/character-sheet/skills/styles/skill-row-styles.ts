import clsx from 'clsx';

export const skillRowStyles = (isSelected: boolean): string =>
  clsx(
    'flex w-full flex-col gap-1 rounded-md border-2 p-3 text-left text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-danube-500 dark:text-gray-100 dark:focus-visible:ring-danube-300',
    {
      'border-danube-500 bg-gray-300 dark:bg-gray-700': isSelected,
      'border-transparent bg-white hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700':
        !isSelected,
    }
  );
