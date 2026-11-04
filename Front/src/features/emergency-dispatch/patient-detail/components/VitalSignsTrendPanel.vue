<script setup lang="ts">
import type { EChartsOption } from 'echarts'
import type { VitalSignsPoint } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { CHART_COLORS, useECharts } from '@/shared/composables/use-echarts'
import { formatDate } from '@/utils/format-date'

type VitalMetric = keyof Omit<VitalSignsPoint, 'measuredAt'>

interface LaneDef {
  key: string
  label: string
  unit: string
  /** 泳道内各条序列（多数泳道 1 条，血压泳道为收缩压/舒张压两条） */
  series: Array<{ metric: VitalMetric; name: string; color: string }>
  decimal?: number
}

const props = defineProps<{
  points: VitalSignsPoint[]
  loading: boolean
  /** 请求失败时置位，用来区分「没有数据」和「加载失败」。 */
  failed?: boolean
}>()

const LANES: LaneDef[] = [
  {
    key: 'heartRate',
    label: '心率',
    unit: '次/分',
    series: [{ metric: 'heartRate', name: '心率', color: CHART_COLORS.red }],
  },
  {
    key: 'respiratoryRate',
    label: '呼吸',
    unit: '次/分',
    series: [{ metric: 'respiratoryRate', name: '呼吸', color: CHART_COLORS.blue }],
  },
  {
    key: 'oxygenSaturation',
    label: '血氧饱和度',
    unit: '%',
    series: [{ metric: 'oxygenSaturation', name: '血氧饱和度', color: CHART_COLORS.primary }],
  },
  {
    key: 'bloodPressure',
    label: '血压',
    unit: 'mmHg',
    series: [
      { metric: 'systolicPressure', name: '收缩压', color: CHART_COLORS.violet },
      { metric: 'diastolicPressure', name: '舒张压', color: CHART_COLORS.secondary },
    ],
  },
  {
    key: 'temperature',
    label: '体温',
    unit: '℃',
    decimal: 1,
    series: [{ metric: 'temperature', name: '体温', color: CHART_COLORS.orange }],
  },
]

/** 泳道布局参数 */
const LANE_HEIGHT = 64
const LANE_STEP = 90

const visible = reactive<Record<string, boolean>>(
  Object.fromEntries(LANES.map((lane) => [lane.key, true])),
)

const chartEl = ref<HTMLElement | null>(null)
const { setOption } = useECharts(chartEl)

function laneHasData(lane: LaneDef) {
  return props.points.some((point) => lane.series.some((item) => point[item.metric] !== undefined))
}

const activeLanes = computed(() => LANES.filter((lane) => visible[lane.key] && laneHasData(lane)))

const latest = computed(() => props.points[props.points.length - 1] ?? null)

function latestText(lane: LaneDef) {
  const point = latest.value
  if (!point) {
    return '—'
  }
  if (lane.series.length > 1) {
    const values = lane.series.map((item) => point[item.metric])
    return values.every((value) => value === undefined)
      ? '—'
      : `${values.map((value) => value ?? '--').join('/')} ${lane.unit}`
  }
  const value = point[lane.series[0].metric]
  return value === undefined ? '—' : `${value} ${lane.unit}`
}

function hexToRgba(hex: string, alpha: number) {
  const value = hex.replace('#', '')
  const r = Number.parseInt(value.slice(0, 2), 16)
  const g = Number.parseInt(value.slice(2, 4), 16)
  const b = Number.parseInt(value.slice(4, 6), 16)
  return `rgba(${r}, ${g}, ${b}, ${alpha})`
}

function buildOption(): EChartsOption {
  const lanes = activeLanes.value
  const timeLabels = props.points.map((point) => formatDate(point.measuredAt, 'MM-DD HH:mm'))

  const grids = lanes.map((_, index) => ({
    left: 48,
    right: 20,
    top: 24 + index * LANE_STEP,
    height: LANE_HEIGHT,
  }))

  const xAxes = lanes.map((_, index) => ({
    type: 'category' as const,
    gridIndex: index,
    data: timeLabels,
    boundaryGap: false,
    axisTick: { show: false },
    axisLine: { show: index === lanes.length - 1, lineStyle: { color: CHART_COLORS.axisLine } },
    axisLabel:
      index === lanes.length - 1
        ? {
            show: true,
            color: CHART_COLORS.textPlaceholder,
            fontSize: 10,
            interval: 1,
          }
        : { show: false },
  }))

  const yAxes = lanes.map((lane, index) => ({
    type: 'value' as const,
    gridIndex: index,
    name: `${lane.label}（${lane.unit}）`,
    nameLocation: 'end' as const,
    nameGap: 10,
    nameTextStyle: {
      color: CHART_COLORS.text,
      fontWeight: 600 as const,
      fontSize: 12,
      align: 'left' as const,
      padding: [0, 0, 0, -42],
    },
    axisLine: { show: false },
    axisTick: { show: false },
    splitLine: { lineStyle: { color: CHART_COLORS.splitLine } },
    axisLabel: {
      color: CHART_COLORS.textPlaceholder,
      fontSize: 10,
      width: 36,
      formatter: lane.decimal
        ? (value: number) => value.toFixed(lane.decimal)
        : (value: number) => `${value}`,
    },
    min: ({ min }: { min: number }) => {
      const pad = Math.max(1, (laneMax(lane) - laneMin(lane)) * 0.25)
      return Math.max(0, Math.floor(min - pad))
    },
    max: ({ max }: { max: number }) =>
      Math.ceil(max + Math.max(1, (laneMax(lane) - laneMin(lane)) * 0.25)),
  }))

  const series = lanes.flatMap((lane, laneIndex) =>
    lane.series.map((item) => ({
      name: item.name,
      type: 'line' as const,
      xAxisIndex: laneIndex,
      yAxisIndex: laneIndex,
      data: props.points.map((point) => point[item.metric] ?? null),
      smooth: 0.35,
      symbol: 'circle' as const,
      symbolSize: 5.5,
      connectNulls: true,
      lineStyle: { width: 2, color: item.color },
      itemStyle: { color: item.color, borderColor: '#ffffff', borderWidth: 1 },
      emphasis: { focus: 'series' as const },
      areaStyle: {
        color: {
          type: 'linear' as const,
          x: 0,
          y: 0,
          x2: 0,
          y2: 1,
          colorStops: [
            { offset: 0, color: hexToRgba(item.color, 0.16) },
            { offset: 1, color: hexToRgba(item.color, 0) },
          ],
        },
      },
    })),
  )

  return {
    animationDuration: 400,
    tooltip: {
      trigger: 'axis',
      backgroundColor: '#ffffff',
      borderColor: CHART_COLORS.axisLine,
      borderWidth: 1,
      padding: [8, 12],
      textStyle: { color: CHART_COLORS.text, fontSize: 12 },
      axisPointer: {
        type: 'line',
        lineStyle: { color: CHART_COLORS.textPlaceholder, type: 'dashed' },
      },
    },
    axisPointer: { link: [{ xAxisIndex: 'all' }] },
    grid: grids,
    xAxis: xAxes,
    yAxis: yAxes,
    series,
  }
}

function laneMin(lane: LaneDef) {
  const values = props.points
    .flatMap((point) => lane.series.map((item) => point[item.metric]))
    .filter((value): value is number => value !== undefined)
  return values.length > 0 ? Math.min(...values) : 0
}

function laneMax(lane: LaneDef) {
  const values = props.points
    .flatMap((point) => lane.series.map((item) => point[item.metric]))
    .filter((value): value is number => value !== undefined)
  return values.length > 0 ? Math.max(...values) : 1
}

function render() {
  if (props.points.length > 0) {
    setOption(buildOption())
  }
}

onMounted(render)

watch(
  () => [props.points, activeLanes.value] as const,
  () => render(),
)

const latestTimeText = computed(() =>
  latest.value ? formatDate(latest.value.measuredAt, 'YYYY-MM-DD HH:mm') : '',
)
</script>

<template>
  <div v-loading="loading" class="trend-panel">
    <template v-if="points.length > 0">
      <div ref="chartEl" class="trend-panel__chart" />

      <div class="trend-panel__legend">
        <button
          v-for="lane in LANES"
          :key="lane.key"
          type="button"
          class="legend-chip"
          :class="{ 'is-hidden': !visible[lane.key] }"
          @click="visible[lane.key] = !visible[lane.key]"
        >
          <i class="legend-chip__dot" :style="{ background: lane.series[0].color }" />
          <span class="legend-chip__label">{{ lane.label }}</span>
          <span class="legend-chip__value">{{ latestText(lane) }}</span>
        </button>
      </div>
      <p class="trend-panel__meta">
        采集区间截止 {{ latestTimeText }} · 各指标独立标尺 · 点击图例可隐藏/显示泳道
      </p>
    </template>
    <DetailEmpty
      v-else-if="!loading"
      :description="props.failed ? '加载失败，请稍后重试' : '暂无体征时序数据'"
    />
  </div>
</template>

<style scoped lang="scss">
.trend-panel {
  min-height: 200px;
}

.trend-panel__chart {
  width: 100%;
  height: calc(24px + 5 * 90px + 4px);
}

.trend-panel__legend {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  justify-content: center;
}

.legend-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  font-size: var(--font-size-xs);
  color: var(--color-text);
  cursor: pointer;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: 999px;
  transition:
    opacity 0.18s ease,
    background-color 0.18s ease;
}

.legend-chip:hover {
  background: var(--color-bg-active);
}

.legend-chip.is-hidden {
  opacity: 0.45;
}

.legend-chip__dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.legend-chip__label {
  font-weight: 500;
}

.legend-chip__value {
  color: var(--color-text-secondary);
}

.trend-panel__meta {
  margin: var(--spacing-sm) 0 0;
  font-size: var(--font-size-xs);
  text-align: center;
  color: var(--color-text-placeholder);
}
</style>
