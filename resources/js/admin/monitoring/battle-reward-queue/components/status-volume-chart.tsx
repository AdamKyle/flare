import React, { useMemo, useState } from 'react';

import RewardQueueCard from './reward-queue-card';
import { ADMIN_MONITORING_CHART_COLORS } from '../../values/admin-monitoring-chart-colors';
import {
  ChartPointsProps,
  StatusVolumeChartProps,
} from '../types/status-volume-chart-props';

const SERIES = [
  {
    key: 'completed',
    label: 'Completed',
    color: ADMIN_MONITORING_CHART_COLORS.emerald,
    dash: '',
  },
  {
    key: 'failed',
    label: 'Failed',
    color: ADMIN_MONITORING_CHART_COLORS.rose,
    dash: '6,3',
  },
  {
    key: 'pending',
    label: 'Pending',
    color: ADMIN_MONITORING_CHART_COLORS.mangoTango,
    dash: '2,2',
  },
  {
    key: 'processing',
    label: 'Processing',
    color: ADMIN_MONITORING_CHART_COLORS.danube,
    dash: '8,2,2,2',
  },
  {
    key: 'resumable',
    label: 'Resumable',
    color: ADMIN_MONITORING_CHART_COLORS.cosmic,
    dash: '4,4',
  },
] as const;

const CHART_H = 200;
const CHART_W = 600;
const PAD_L = 48;
const PAD_R = 16;
const PAD_T = 12;
const PAD_B = 36;
const INNER_W = CHART_W - PAD_L - PAD_R;
const INNER_H = CHART_H - PAD_T - PAD_B;
const TABLE_PAGE = 10;
const MAX_X_LABELS = 8;

function sparseLabels(periods: string[]): number[] {
  const periodCount = periods.length;
  if (periodCount <= MAX_X_LABELS) {
    return periods.map((_, index) => index);
  }
  const step = Math.ceil(periodCount / MAX_X_LABELS);
  const indices: number[] = [];
  for (let index = 0; index < periodCount; index += step) {
    indices.push(index);
  }
  if (indices[indices.length - 1] !== periodCount - 1) {
    indices.push(periodCount - 1);
  }
  return indices;
}

function niceYTicks(max: number): number[] {
  if (max === 0) {
    return [0, 1, 2, 3, 4];
  }
  const raw = max / 4;
  const magnitude = Math.pow(10, Math.floor(Math.log10(raw)));
  const nice = Math.ceil(raw / magnitude) * magnitude;
  return [0, nice, nice * 2, nice * 3, nice * 4];
}

function shortLabel(period: string): string {
  if (period.includes(' ')) {
    const parts = period.split(' ');
    return parts[1]?.substring(0, 5) ?? period;
  }
  if (period.length > 8) {
    return period.substring(5);
  }
  return period;
}

function InlineSvgChart({ points }: ChartPointsProps) {
  const periods = points.map((point) => point.period);
  const maxValue = points.reduce(
    (maximum, point) =>
      Math.max(
        maximum,
        point.completed,
        point.failed,
        point.pending,
        point.processing,
        point.resumable ?? 0
      ),
    0
  );
  const yTicks = useMemo(() => niceYTicks(maxValue), [maxValue]);
  const yMax = yTicks[yTicks.length - 1] ?? 4;
  const xLabelIndices = useMemo(() => sparseLabels(periods), [periods]);

  const xPos = (index: number) =>
    PAD_L + (index / Math.max(periods.length - 1, 1)) * INNER_W;
  const yPos = (value: number) =>
    PAD_T + INNER_H - (value / Math.max(yMax, 1)) * INNER_H;

  return (
    <svg
      viewBox={`0 0 ${CHART_W} ${CHART_H}`}
      className="min-h-35 w-full"
      role="img"
      aria-hidden="true"
    >
      {yTicks.map((tick) => (
        <g key={tick}>
          <line
            x1={PAD_L}
            x2={PAD_L + INNER_W}
            y1={yPos(tick)}
            y2={yPos(tick)}
            stroke="currentColor"
            strokeOpacity={0.15}
            strokeWidth={1}
          />
          <text
            x={PAD_L - 4}
            y={yPos(tick) + 4}
            textAnchor="end"
            fontSize={10}
            fill="currentColor"
            opacity={0.6}
          >
            {tick}
          </text>
        </g>
      ))}

      {SERIES.map(({ key, color, dash }) => {
        const linePath = points
          .map((point, index) => {
            const value = point[key] ?? 0;
            return `${index === 0 ? 'M' : 'L'} ${xPos(index)} ${yPos(value)}`;
          })
          .join(' ');
        return (
          <path
            key={key}
            d={linePath}
            fill="none"
            stroke={color}
            strokeWidth={2}
            strokeDasharray={dash || undefined}
          />
        );
      })}

      {xLabelIndices.map((labelIndex) => (
        <text
          key={labelIndex}
          x={xPos(labelIndex)}
          y={PAD_T + INNER_H + 16}
          textAnchor="middle"
          fontSize={9}
          fill="currentColor"
          opacity={0.65}
        >
          {shortLabel(periods[labelIndex] ?? '')}
        </text>
      ))}

      <line
        x1={PAD_L}
        x2={PAD_L + INNER_W}
        y1={PAD_T + INNER_H}
        y2={PAD_T + INNER_H}
        stroke="currentColor"
        strokeOpacity={0.3}
        strokeWidth={1}
      />
      <line
        x1={PAD_L}
        x2={PAD_L}
        y1={PAD_T}
        y2={PAD_T + INNER_H}
        stroke="currentColor"
        strokeOpacity={0.3}
        strokeWidth={1}
      />
    </svg>
  );
}

function ChartLegend() {
  return (
    <div
      className="mt-3 flex flex-wrap gap-4 text-xs"
      aria-label="Chart legend"
    >
      {SERIES.map(({ key, label, color }) => (
        <div key={key} className="flex items-center gap-1.5">
          <span
            className="inline-block h-2 w-6 rounded-sm"
            style={{ backgroundColor: color }}
            aria-hidden="true"
          />
          <span className="text-gray-700 capitalize dark:text-gray-300">
            {label}
          </span>
        </div>
      ))}
    </div>
  );
}

function ChartDataTable({ points }: ChartPointsProps) {
  const [page, setPage] = useState(1);
  const totalPages = Math.max(1, Math.ceil(points.length / TABLE_PAGE));
  const slice = points.slice((page - 1) * TABLE_PAGE, page * TABLE_PAGE);

  const handlePreviousPage = () => {
    setPage((currentPage) => currentPage - 1);
  };

  const handleNextPage = () => {
    setPage((currentPage) => currentPage + 1);
  };

  const renderPagination = () => {
    if (totalPages <= 1) {
      return null;
    }

    return (
      <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <span className="text-gray-700 dark:text-gray-300">
          Page {page} of {totalPages}
        </span>
        <div className="flex gap-2">
          <button
            type="button"
            className="rounded border border-gray-300 px-2 py-1 disabled:opacity-40 dark:border-gray-600"
            disabled={page <= 1}
            onClick={handlePreviousPage}
          >
            Previous
          </button>
          <button
            type="button"
            className="rounded border border-gray-300 px-2 py-1 disabled:opacity-40 dark:border-gray-600"
            disabled={page >= totalPages}
            onClick={handleNextPage}
          >
            Next
          </button>
        </div>
      </div>
    );
  };

  return (
    <details className="mt-3 text-sm text-gray-700 dark:text-gray-200">
      <summary className="cursor-pointer font-medium">
        View chart data table
      </summary>
      <div className="mt-2 overflow-x-auto">
        <table className="w-full text-left text-xs">
          <thead>
            <tr className="border-b dark:border-gray-700">
              <th scope="col" className="p-2">
                Period
              </th>
              <th scope="col" className="p-2">
                Completed
              </th>
              <th scope="col" className="p-2">
                Failed
              </th>
              <th scope="col" className="p-2">
                Pending
              </th>
              <th scope="col" className="p-2">
                Processing
              </th>
              <th scope="col" className="p-2">
                Resumable
              </th>
            </tr>
          </thead>
          <tbody>
            {slice.map((point) => (
              <tr className="border-t dark:border-gray-700" key={point.period}>
                <td className="p-2">{point.period}</td>
                <td className="p-2">{point.completed}</td>
                <td className="p-2">{point.failed}</td>
                <td className="p-2">{point.pending}</td>
                <td className="p-2">{point.processing}</td>
                <td className="p-2">{point.resumable ?? 0}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {renderPagination()}
    </details>
  );
}

export default function StatusVolumeChart({
  title,
  description,
  points,
}: StatusVolumeChartProps) {
  const total = points.reduce(
    (sum, point) =>
      sum + point.completed + point.failed + point.pending + point.processing,
    0
  );
  const completedTotal = points.reduce(
    (sum, point) => sum + point.completed,
    0
  );
  const failedTotal = points.reduce((sum, point) => sum + point.failed, 0);
  const pendingTotal = points.reduce((sum, point) => sum + point.pending, 0);
  const processingTotal = points.reduce(
    (sum, point) => sum + point.processing,
    0
  );
  const summary = `${title}: ${total} total requests — completed ${completedTotal}, failed ${failedTotal}, pending ${pendingTotal}, processing ${processingTotal}.`;

  return (
    <RewardQueueCard title={title} description={description}>
      {points.length === 0 ? (
        <p className="text-sm text-gray-700 dark:text-gray-300">
          No requests in this period.
        </p>
      ) : (
        <>
          <p className="sr-only">{summary}</p>
          <InlineSvgChart points={points} />
          <ChartLegend />
          <ChartDataTable points={points} />
        </>
      )}
    </RewardQueueCard>
  );
}
