<script setup lang="ts">
import type { WarningTrendPoint } from '../types/warning-overview'
import { computed } from 'vue'

interface Props {
  /** 趋势数据，按日升序 */
  points: WarningTrendPoint[]
}

const props = defineProps<Props>()

const WIDTH = 600
const HEIGHT = 170
const TOP_PAD = 10

const niceMax = computed(() => {
  const max = Math.max(...props.points.map((point) => point.total), 1)
  return Math.ceil(max / 20) * 20
})

const step = computed(() => (props.points.length > 1 ? WIDTH / (props.points.length - 1) : WIDTH))

function yOf(value: number) {
  return HEIGHT - (value / niceMax.value) * (HEIGHT - TOP_PAD)
}

function buildLine(values: number[]) {
  if (!values.length) {
    return ''
  }
  let path = `M 0 ${yOf(values[0])}`
  for (let index = 1; index < values.length; index += 1) {
    const x = index * step.value
    const prevX = (index - 1) * step.value
    const prevY = yOf(values[index - 1])
    const currentY = yOf(values[index])
    const midX = (prevX + x) / 2
    path += ` C ${midX} ${prevY}, ${midX} ${currentY}, ${x} ${currentY}`
  }
  return path
}

function buildArea(values: number[]) {
  const line = buildLine(values)
  if (!line) {
    return ''
  }
  const lastX = (values.length - 1) * step.value
  return `${line} L ${lastX} ${HEIGHT} L 0 ${HEIGHT} Z`
}

const totalArea = computed(() => buildArea(props.points.map((point) => point.total)))
const criticalArea = computed(() => buildArea(props.points.map((point) => point.critical)))
const handledArea = computed(() => buildArea(props.points.map((point) => point.handled)))

/** 横轴标签：首、中、尾三点 */
const xLabels = computed(() => {
  const list = props.points
  if (!list.length) {
    return []
  }
  const middle = Math.floor((list.length - 1) / 2)
  return [list[0].label, list[middle].label, list[list.length - 1].label]
})

const yLabels = computed(() => [niceMax.value, Math.round(niceMax.value / 2), 0])
</script>

<template>
  <div v-if="points.length" class="trend">
    <div class="trend__plot">
      <ul class="trend__y-axis">
        <li v-for="label in yLabels" :key="label">{{ label }}</li>
      </ul>
      <svg
        class="trend__svg"
        :viewBox="`0 0 ${WIDTH} ${HEIGHT}`"
        preserveAspectRatio="none"
        role="img"
        aria-label="近 30 日预警趋势"
      >
        <defs>
          <linearGradient id="trend-total" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--chart-5)" stop-opacity="0.62" />
            <stop offset="100%" stop-color="var(--chart-5)" stop-opacity="0.16" />
          </linearGradient>
          <linearGradient id="trend-critical" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--chart-4)" stop-opacity="0.7" />
            <stop offset="100%" stop-color="var(--chart-4)" stop-opacity="0.2" />
          </linearGradient>
          <linearGradient id="trend-handled" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--chart-1)" stop-opacity="0.62" />
            <stop offset="100%" stop-color="var(--chart-1)" stop-opacity="0.12" />
          </linearGradient>
        </defs>

        <line
          v-for="value in [0.25, 0.5, 0.75]"
          :key="value"
          x1="0"
          :y1="HEIGHT * value"
          :x2="WIDTH"
          :y2="HEIGHT * value"
          stroke="var(--color-border-light)"
          stroke-dasharray="4 4"
        />

        <path :d="totalArea" fill="url(#trend-total)" />
        <path :d="handledArea" fill="url(#trend-handled)" />
        <path :d="criticalArea" fill="url(#trend-critical)" />

        <rect
          v-for="(point, index) in points"
          :key="point.label"
          :x="index * step - step / 2"
          y="0"
          :width="step"
          :height="HEIGHT"
          fill="transparent"
        >
          <title>
            {{ point.label }} · 新增 {{ point.total }} 条 · 高危 {{ point.critical }} 条 · 已处置
            {{ point.handled }} 条
          </title>
        </rect>
      </svg>
    </div>

    <ul class="trend__x-axis">
      <li v-for="label in xLabels" :key="label">{{ label }}</li>
    </ul>

    <ul class="trend__legend">
      <li class="trend__legend-item"><i class="trend__dot trend__dot--total" />每日预警</li>
      <li class="trend__legend-item"><i class="trend__dot trend__dot--critical" />高危预警</li>
      <li class="trend__legend-item"><i class="trend__dot trend__dot--handled" />处置完成</li>
    </ul>
  </div>
  <el-empty v-else description="暂无趋势数据" :image-size="56" />
</template>

<style scoped lang="scss">
.trend {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.trend__plot {
  display: flex;
  gap: 6px;
  align-items: stretch;
}

.trend__y-axis {
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  justify-content: space-between;
  margin: 0;
  padding: 0 0 2px;
  color: var(--color-text-placeholder);
  font-size: 9px;
  list-style: none;
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.trend__svg {
  flex: 1;
  width: 100%;
  height: 170px;
}

.trend__x-axis {
  display: flex;
  justify-content: space-between;
  margin: 0 0 0 24px;
  padding: 0;
  color: var(--color-text-placeholder);
  font-size: 9px;
  list-style: none;
}

.trend__legend {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
  justify-content: center;
  margin: 6px 0 0;
  padding: 0;
  color: var(--color-text-secondary);
  font-size: 10px;
  list-style: none;
}

.trend__legend-item {
  display: flex;
  gap: 4px;
  align-items: center;
}

.trend__dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}

.trend__dot--total {
  background: var(--chart-5);
}

.trend__dot--critical {
  background: var(--chart-4);
}

.trend__dot--handled {
  background: var(--chart-1);
}
</style>
