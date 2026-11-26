import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import WhosPlayingActivityChartProps from './types/whos-playing-activity-chart-props';
import { useFetchWhosPlayingActivity } from '../api/hooks/use-fetch-whos-playing-activity';
import WhosPlayingActivityPointDefinition from '../types/whos-playing-activity-point-definition';
import { buildActivityPoints } from '../utils/build-activity-points';
import { formatChartDay } from '../utils/format-chart-day';

import { formatNumberWithCommas } from 'game-utils/format-number';

import LineChartLineDefinition from 'ui/charts/line-chart/definitions/line-chart-line-definition';
import LineChartYAxisDefinition from 'ui/charts/line-chart/definitions/line-chart-y-axis-definition';
import LineChartColor from 'ui/charts/line-chart/enums/line-chart-color';
import LineChartXAxisType from 'ui/charts/line-chart/enums/line-chart-x-axis-type';
import LineChartYAxisType from 'ui/charts/line-chart/enums/line-chart-y-axis-type';
import LineChart from 'ui/charts/line-chart/line-chart';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const ACTIVITY_Y_AXES: LineChartYAxisDefinition[] = [
  {
    key: 'activity',
    type: LineChartYAxisType.COUNT,
    visible: true,
    start_at_zero: true,
    value_formatter: formatNumberWithCommas,
  },
];

const ACTIVITY_LINES: Array<
  LineChartLineDefinition<WhosPlayingActivityPointDefinition>
> = [
  {
    data_key: 'logins',
    label: 'Logins',
    color: LineChartColor.DANUBE,
    y_axis_key: 'activity',
    value_formatter: formatNumberWithCommas,
  },
  {
    data_key: 'sign_ups',
    label: 'Sign-ups',
    color: LineChartColor.EMERALD,
    y_axis_key: 'activity',
    value_formatter: formatNumberWithCommas,
  },
];

const WhosPlayingActivityChart = ({
  period,
}: WhosPlayingActivityChartProps): ReactNode => {
  const { data, loading, error } = useFetchWhosPlayingActivity(period);

  if (loading) {
    return <InfiniteLoader />;
  }

  if (error) {
    return <ApiErrorAlert apiError={error.message} />;
  }

  if (!data) {
    return null;
  }

  return (
    <LineChart<WhosPlayingActivityPointDefinition>
      data={buildActivityPoints(data)}
      x_data_key="day"
      x_label="Day"
      x_axis_type={LineChartXAxisType.TIME}
      x_formatter={formatChartDay}
      y_axes={ACTIVITY_Y_AXES}
      lines={ACTIVITY_LINES}
      accessibility_label="Logins and sign-ups per day line chart"
    />
  );
};

export default WhosPlayingActivityChart;
