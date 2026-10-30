<script setup lang="ts">
import type { EChartsOption } from 'echarts'
import type { GrassrootsVitalTrendPoint } from '@/shared/api/grassroots-monitor-api'
import { onMounted, ref, watch } from 'vue'
import { CHART_COLORS, useECharts } from '@/shared/composables/use-echarts'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  points: GrassrootsVitalTrendPoint[]
  loading: boolean
}>()

const chartEl = ref<HTMLElement | null>(null)
const { setOption } = useECharts(chartEl)

const SERIES = [
  { key: 'hr', name: '心率', color: CHART_COLORS.red, axis: 0 },
  { key: 'spo2', name: '血氧', color: CHART_COLORS.primary, axis: 1 },
  { key: 'rr', name: '呼吸', color: CHART_COLORS.blue, axis: 0 },
] as const

function buildOption(): EChartsOption {
  const timeLabels = props.points.map((point) => formatDate(point.measuredAt, 'HH:mm'))
  return {
    animationDuration: 400,
    tooltip: {
      trigger: 'axis',
      backgroundColor: CHART_COLORS.tooltipBg,
      borderColor: CHART_COLORS.axisLine,
      borderWidth: 1,
      padding: [8, 12],
      textStyle: { color: CHART_COLORS.text, fontSize: 12 },
    },
    legend: {
      data: SERIES.map((item) => item.name),
      top: 0,
      textStyle: { color: CHART_COLORS.textSecondary, fontSize: 12 },
    },
    grid: { left: 48, right: 48, top: 36, bottom: 26 },
    xAxis: {
      type: 'category',
      data: timeLabels,
      boundaryGap: false,
      axisTick: { show: false },
      axisLine: { lineStyle: { color: CHART_COLORS.axisLine } },
      axisLabel: { color: CHART_COLORS.textPlaceholder, fontSize: 10 },
    },
    yAxis: [
      {
        type: 'value',
        name: '次/分',
        nameTextStyle: { color: CHART_COLORS.textSecondary, fontSize: 11 },
        axisLabel: { color: CHART_COLORS.textPlaceholder, fontSize: 10 },
        splitLine: { lineStyle: { color: CHART_COLORS.splitLine } },
      },
      {
        type: 'value',
        name: '%',
        nameTextStyle: { color: CHART_COLORS.textSecondary, fontSize: 11 },
        axisLabel: { color: CHART_COLORS.textPlaceholder, fontSize: 10 },
        splitLine: { show: false },
      },
    ],
    series: SERIES.map((item) => ({
      name: item.name,
      type: 'line',
      yAxisIndex: item.axis,
      data: props.points.map((point) => point[item.key]),
      smooth: 0.3,
      symbol: 'circle',
      symbolSize: 4,
      lineStyle: { width: 2, color: item.color },
      itemStyle: { color: item.color },
    })),
  }
}

function render() {
  if (props.points.length > 0) {
    setOption(buildOption())
  }
}

onMounted(render)

watch(
  () => props.points,
  () => render(),
)
</script>

<template>
  <div v-loading="loading" class="vital-trend">
    <template v-if="points.length > 0">
      <div ref="chartEl" class="vital-trend__chart" />
    </template>
    <p v-else-if="!loading" class="vital-trend__empty">暂无体征时序数据</p>
  </div>
</template>

<style scoped lang="scss">
.vital-trend {
  min-height: 220px;
}

.vital-trend__chart {
  width: 100%;
  height: 220px;
}

.vital-trend__empty {
  margin: 0;
  padding: 72px 0;
  font-size: var(--font-size-sm);
  text-align: center;
  color: var(--color-text-secondary);
}
</style>
