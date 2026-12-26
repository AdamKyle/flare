import clsx from 'clsx';
import React, { ReactNode } from 'react';

import { DataTableAriaSort } from 'ui/data-table/enums/data-table-aria-sort';
import DataTableActionDefinition from 'ui/data-table/types/data-table-action-definition';
import DataTableColumnDefinition from 'ui/data-table/types/data-table-column-definition';
import DataTableTableProps from 'ui/data-table/types/data-table-table-props';

const DataTableTable = <TRow,>({
  caption,
  rows,
  row_id,
  columns,
  empty_message,
  sort_key,
  sort_direction,
  on_sort_change,
  on_row_activate,
  row_actions,
}: DataTableTableProps<TRow>): ReactNode => {
  const resolveColumnSortKey = (
    column: DataTableColumnDefinition<TRow>
  ): string => column.sort_key ?? column.key;

  const isIdentityColumnIndex = (index: number): boolean => index === 0;

  const resolveColumnSortDirection = (
    column: DataTableColumnDefinition<TRow>
  ): DataTableAriaSort => {
    if (resolveColumnSortKey(column) !== sort_key) {
      return DataTableAriaSort.NONE;
    }

    return sort_direction === 'desc'
      ? DataTableAriaSort.DESCENDING
      : DataTableAriaSort.ASCENDING;
  };

  const resolveSortActionLabel = (
    column: DataTableColumnDefinition<TRow>,
    columnSortDirection: DataTableAriaSort
  ): string => {
    if (columnSortDirection === DataTableAriaSort.ASCENDING) {
      return `Sort by ${column.header}, currently ascending. Activate to sort descending.`;
    }

    if (columnSortDirection === DataTableAriaSort.DESCENDING) {
      return `Sort by ${column.header}, currently descending. Activate to sort ascending.`;
    }

    return `Sort by ${column.header}`;
  };

  const renderSortIcon = (
    column: DataTableColumnDefinition<TRow>
  ): ReactNode => {
    if (resolveColumnSortKey(column) !== sort_key) {
      return (
        <i
          className="fas fa-sort text-gray-700 dark:text-gray-500"
          aria-hidden="true"
        />
      );
    }

    if (sort_direction === 'desc') {
      return <i className="fas fa-sort-down" aria-hidden="true" />;
    }

    return <i className="fas fa-sort-up" aria-hidden="true" />;
  };

  const handleSortChange = (column: DataTableColumnDefinition<TRow>) => () => {
    on_sort_change?.(resolveColumnSortKey(column));
  };

  const handleRowAction =
    (row: TRow, action: DataTableActionDefinition<TRow>) => () => {
      action.on_click(row);
    };

  const handleRowActivate = (row: TRow) => () => {
    on_row_activate?.(row);
  };

  const renderHeaderContent = (
    column: DataTableColumnDefinition<TRow>
  ): ReactNode => {
    if (column.header_screen_reader_only) {
      return <span className="sr-only">{column.header}</span>;
    }

    if (!column.sortable || !on_sort_change) {
      return column.header;
    }

    const columnSortDirection = resolveColumnSortDirection(column);
    const sortActionLabel = resolveSortActionLabel(column, columnSortDirection);

    return (
      <button
        type="button"
        onClick={handleSortChange(column)}
        aria-label={sortActionLabel}
        className="focus-visible:ring-brand-600 dark:focus-visible:ring-brand-400 inline-flex items-center gap-1 rounded-sm font-semibold focus:outline-none focus-visible:ring-2"
      >
        <span>{column.header}</span>
        {renderSortIcon(column)}
      </button>
    );
  };

  const renderActivateLabel = (index: number): ReactNode => {
    if (!isIdentityColumnIndex(index) || !on_row_activate) {
      return null;
    }

    return <span className="sr-only">Activate</span>;
  };

  const renderHeader = (
    column: DataTableColumnDefinition<TRow>,
    index: number
  ): ReactNode => {
    const columnAriaSort = column.sortable
      ? resolveColumnSortDirection(column)
      : undefined;
    const columnStyle = column.minimum_width
      ? { minWidth: column.minimum_width }
      : undefined;

    return (
      <th
        key={column.key}
        scope="col"
        aria-sort={columnAriaSort}
        className={clsx(
          'px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-gray-700 uppercase dark:text-gray-300',
          column.header_class_name
        )}
        style={columnStyle}
      >
        {renderActivateLabel(index)}
        {renderHeaderContent(column)}
      </th>
    );
  };

  const renderHeaders = (): ReactNode => columns.map(renderHeader);

  const renderRowAction = (
    row: TRow,
    action: DataTableActionDefinition<TRow>
  ): ReactNode => {
    const actionAriaLabel = action.aria_label
      ? action.aria_label(row)
      : action.label;

    return (
      <button
        key={action.key}
        type="button"
        onClick={handleRowAction(row, action)}
        aria-label={actionAriaLabel}
        className="focus-visible:ring-brand-600 dark:focus-visible:ring-brand-400 ml-2 rounded-sm text-sm font-medium text-gray-700 hover:text-gray-900 hover:underline focus:outline-none focus-visible:ring-2 dark:text-gray-300 dark:hover:text-gray-100"
      >
        {action.label}
      </button>
    );
  };

  const renderRowActions = (row: TRow): ReactNode => {
    if (!row_actions || row_actions.length === 0) {
      return null;
    }

    return row_actions.map((action: DataTableActionDefinition<TRow>) =>
      renderRowAction(row, action)
    );
  };

  const renderIdentityCell = (
    row: TRow,
    column: DataTableColumnDefinition<TRow>
  ): ReactNode => {
    if (!on_row_activate) {
      return column.value(row);
    }

    return (
      <>
        <button
          type="button"
          onClick={handleRowActivate(row)}
          className="focus-visible:ring-brand-600 dark:focus-visible:ring-brand-400 w-full rounded-sm text-left font-semibold text-gray-900 hover:underline focus:outline-none focus-visible:ring-2 dark:text-gray-100"
        >
          <span>{column.value(row)}</span>
        </button>
        {renderRowActions(row)}
      </>
    );
  };

  const renderCell = (
    row: TRow,
    column: DataTableColumnDefinition<TRow>,
    index: number
  ): ReactNode => {
    const isIdentityColumn = isIdentityColumnIndex(index);
    const cellContent = isIdentityColumn
      ? renderIdentityCell(row, column)
      : column.value(row);

    return (
      <td
        key={column.key}
        className={clsx(
          'px-3 py-2.5 align-top text-sm break-words text-gray-900 dark:text-gray-100',
          column.class_name
        )}
      >
        {cellContent}
      </td>
    );
  };

  const renderRow = (row: TRow): ReactNode => (
    <tr
      key={row_id(row)}
      className="border-b border-gray-200 last:border-0 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-700"
    >
      {columns.map((column, index) => renderCell(row, column, index))}
    </tr>
  );

  const renderEmptyRow = (): ReactNode => (
    <tr>
      <td
        colSpan={columns.length}
        className="px-3 py-6 text-center text-sm text-gray-700 dark:text-gray-300"
      >
        {empty_message}
      </td>
    </tr>
  );

  const renderTableBody = (): ReactNode => {
    if (rows.length === 0) {
      return renderEmptyRow();
    }

    return rows.map(renderRow);
  };

  return (
    <div className="w-full overflow-x-auto">
      <table className="w-full border-collapse">
        <caption className="sr-only">{caption}</caption>
        <thead>
          <tr className="border-b border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-800">
            {renderHeaders()}
          </tr>
        </thead>
        <tbody>{renderTableBody()}</tbody>
      </table>
    </div>
  );
};

export default DataTableTable;
