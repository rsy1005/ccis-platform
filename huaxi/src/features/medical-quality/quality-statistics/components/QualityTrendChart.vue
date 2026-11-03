<script setup lang="ts">
import type { QualityTrendPoint } from '../types/quality-statistics'
import { computed } from 'vue'

interface Props {
  /** 走势数据 */
  points: QualityTrendPoint[]
}

const props = defineProps<Props>()

const WIDTH = 640
const HEIGHT = 240
const PADDING = { top: 16, right: 16, bottom: 34, left: 34 }

const plotWidth = WIDTH - PADDING.left - PADDING.right
const plotHeight = HEIGHT - PADDING.top - PADDING.bottom

/** 纵轴至少展示到 4，保证周视图与原型一致 */
const axisMax = computed(() => {
  const values = props.points.flatMap((point) => [point.found, point.closed])
  return Math.max(4, ...values)
})

const yTicks = computed(() => {
  const step = Math.max(1, Math.ceil(axisMax.value / 4))
  const ticks: number[] = []
  for (let value = 0; value <= axisMax.value; value += step) {
    ticks.push(value)
  }
  return ticks
})

function xAt(index: number) {
  const count = props.points.length
  if (count <= 1) {
    return PADDING.left + plotWidth / 2
  }
  return PADDING.left + (plotWidth * index) / (count - 1)
}

function yAt(value: number) {
  return PADDING.top + plotHeight - (plotHeight * value) / axisMax.value
}

/** 使用三次贝塞尔把折线平滑成曲线 */
function smoothPath(values: number[]) {
  const coords = values.map((value, index) => ({ x: xAt(index), y: yAt(value) }))
  if (!coords.length) {
    return ''
  }
  let path = `M ${coords[0].x} ${coords[0].y}`
  for (let index = 0; index < coords.length - 1; index += 1) {
    const previous = coords[index - 1] ?? coords[index]
    const current = coords[index]
    const next = coords[index + 1]
    const after = coords[index + 2] ?? next
    const control1X = current.x + (next.x - previous.x) / 6
    const control1Y = current.y + (next.y - previous.y) / 6
    const control2X = next.x - (after.x - current.x) / 6
    const control2Y = next.y - (after.y - current.y) / 6
    path += ` C ${control1X} ${control1Y}, ${control2X} ${control2Y}, ${next.x} ${next.y}`
  }
  return path
}

const foundPath = computed(() => smoothPath(props.points.map((point) => point.found)))
const closedPath = computed(() => smoothPath(props.points.map((point) => point.closed)))
</script>

<template>
  <div class="trend-chart">
    <svg
      class="trend-chart__svg"
      :viewBox="`0 0 ${WIDTH} ${HEIGHT}`"
      role="img"
      aria-label="问题发现与销号走势"
    >
      <g class="trend-chart__grid">
        <line
          v-for="tick in yTicks"
          :key="`grid-${tick}`"
          :x1="PADDING.left"
          :x2="WIDTH - PADDING.right"
          :y1="yAt(tick)"
          :y2="yAt(tick)"
        />
      </g>

      <g class="trend-chart__axis">
        <text
          v-for="tick in yTicks"
          :key="`tick-${tick}`"
          :x="PADDING.left - 10"
          :y="yAt(tick) + 4"
          text-anchor="end"
        >
          {{ tick }}
        </text>
        <text
          v-for="(point, index) in points"
          :key="`label-${point.label}`"
          :x="xAt(index)"
          :y="HEIGHT - 12"
          text-anchor="middle"
        >
          {{ point.label }}
        </text>
      </g>

      <path class="trend-chart__line trend-chart__line--found" :d="foundPath" />
      <path class="trend-chart__line trend-chart__line--closed" :d="closedPath" />

      <circle
        v-for="(point, index) in points"
        :key="`found-${point.label}`"
        class="trend-chart__dot trend-chart__dot--found"
        :cx="xAt(index)"
        :cy="yAt(point.found)"
        r="3"
      />
      <circle
        v-for="(point, index) in points"
        :key="`closed-${point.label}`"
        class="trend-chart__dot trend-chart__dot--closed"
        :cx="xAt(index)"
        :cy="yAt(point.closed)"
        r="3"
      />
    </svg>

    <div class="trend-chart__legend">
      <span class="trend-chart__legend-item">
        <i class="trend-chart__legend-dot trend-chart__legend-dot--found" />
        发现问题
      </span>
      <span class="trend-chart__legend-item">
        <i class="trend-chart__legend-dot trend-chart__legend-dot--closed" />
        完成销号
      </span>
    </div>
  </div>
</template>

<style scoped lang="scss">
.trend-chart {
  display: flex;
  flex-direction: column;
  gap: 4px;
  justify-content: center;
  min-height: 220px;
}

.trend-chart__svg {
  width: 100%;
  height: auto;
}

.trend-chart__grid line {
  stroke: var(--color-border-light);
  stroke-width: 1;
}

.trend-chart__axis text {
  fill: var(--color-text-placeholder);
  font-size: 11px;
}

.trend-chart__line {
  fill: none;
  stroke-width: 2;
  stroke-linecap: round;
}

.trend-chart__line--found {
  stroke: var(--chart-5);
}

.trend-chart__line--closed {
  stroke: var(--chart-1);
}

.trend-chart__dot {
  stroke: var(--color-bg-container);
  stroke-width: 1.5;
}

.trend-chart__dot--found {
  fill: var(--chart-5);
}

.trend-chart__dot--closed {
  fill: var(--chart-1);
}

.trend-chart__legend {
  display: flex;
  gap: 18px;
  justify-content: center;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.trend-chart__legend-item {
  display: flex;
  gap: 6px;
  align-items: center;
}

.trend-chart__legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.trend-chart__legend-dot--found {
  background: var(--chart-5);
}

.trend-chart__legend-dot--closed {
  background: var(--chart-1);
}
</style>
