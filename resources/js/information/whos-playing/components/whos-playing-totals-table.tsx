import React, { ReactNode } from 'react';

import WhosPlayingTotalsTableProps from './types/whos-playing-totals-table-props';
import WhosPlayingTotalsRowDefinition from '../types/whos-playing-totals-row-definition';

import { formatNumberWithCommas } from 'game-utils/format-number';

import DataTableTable from 'ui/data-table/data-table-table';
import DataTableColumnDefinition from 'ui/data-table/types/data-table-column-definition';

const NUMBER_HEADER_CSS = 'text-right';
const NUMBER_CELL_CSS = 'text-right tabular-nums';

const TOTALS_COLUMNS: DataTableColumnDefinition<WhosPlayingTotalsRowDefinition>[] =
  [
    {
      key: 'label',
      header: 'Activity',
      header_screen_reader_only: true,
      class_name: 'font-bold',
      value: (row) => row.label,
    },
    {
      key: 'last_hour',
      header: 'Last hour',
      header_class_name: NUMBER_HEADER_CSS,
      class_name: NUMBER_CELL_CSS,
      value: (row) => formatNumberWithCommas(row.last_hour),
    },
    {
      key: 'today',
      header: 'Today',
      header_class_name: NUMBER_HEADER_CSS,
      class_name: NUMBER_CELL_CSS,
      value: (row) => formatNumberWithCommas(row.today),
    },
    {
      key: 'last_month',
      header: 'Last month',
      header_class_name: NUMBER_HEADER_CSS,
      class_name: NUMBER_CELL_CSS,
      value: (row) => formatNumberWithCommas(row.last_month),
    },
    {
      key: 'last_year',
      header: 'Last year',
      header_class_name: NUMBER_HEADER_CSS,
      class_name: NUMBER_CELL_CSS,
      value: (row) => formatNumberWithCommas(row.last_year),
    },
  ];

const WhosPlayingTotalsTable = ({
  rows,
}: WhosPlayingTotalsTableProps): ReactNode => {
  return (
    <DataTableTable
      caption="Sign-ups and logins by period"
      rows={rows}
      row_id={(row) => row.label}
      columns={TOTALS_COLUMNS}
      empty_message="No totals yet."
    />
  );
};

export default WhosPlayingTotalsTable;
