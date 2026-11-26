import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';

import WhosPlayingSessionLengthChartProps from './types/whos-playing-session-length-chart-props';
import { useFetchWhosPlayingSessionLength } from '../api/hooks/use-fetch-whos-playing-session-length';
import WhosPlayingSessionLengthPointDefinition from '../types/whos-playing-session-length-point-definition';
import { buildSessionLengthPoints } from '../utils/build-session-length-points';
import { formatChartDay } from '../utils/format-chart-day';

import { formatFloat } from 'game-utils/format-number';

import LineChartLineDefinition from 'ui/charts/line-chart/definitions/line-chart-line-definition';
import LineChartYAxisDefinition from 'ui/charts/line-chart/definitions/line-chart-y-axis-definition';
import LineChartColor from 'ui/charts/line-chart/enums/line-chart-color';
import LineChartXAxisType from 'ui/charts/line-chart/enums/line-chart-x-axis-type';
import LineChartYAxisType from 'ui/charts/line-chart/enums/line-chart-y-axis-type';
import LineChart from 'ui/charts/line-chart/line-chart';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const SESSION_LENGTH_Y_AXES: LineChartYAxisDefinition[] = [
  {
    key: 'minutes',
    type: LineChartYAxisType.NUMBER,
    visible: true,
    start_at_zero: true,
    value_formatter: formatFloat,
  },
];

const SESSION_LENGTH_LINES: Array<
  LineChartLineDefinition<WhosPlayingSessionLengthPointDefinition>
> = [
  {
    data_key: 'minutes',
    label: 'Average session length in minutes',
    color: LineChartColor.DANUBE,
    y_axis_key: 'minutes',
    value_formatter: formatFloat,
  },
];

const WhosPlayingSessionLengthChart = ({
  period,
}: WhosPlayingSessionLengthChartProps): ReactNode => {
  const { data, loading, error } = useFetchWhosPlayingSessionLength(period);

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
    <LineChart<WhosPlayingSessionLengthPointDefinition>
      data={buildSessionLengthPoints(data)}
      x_data_key="day"
      x_label="Day"
      x_axis_type={LineChartXAxisType.TIME}
      x_formatter={formatChartDay}
      y_axes={SESSION_LENGTH_Y_AXES}
      lines={SESSION_LENGTH_LINES}
      accessibility_label="Average session length per day line chart"
    />
  );
};

export default WhosPlayingSessionLengthChart;
