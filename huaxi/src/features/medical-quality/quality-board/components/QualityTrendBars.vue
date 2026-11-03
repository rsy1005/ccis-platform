<script setup lang="ts">
import type { QualityBoardTrendPoint } from '../types/quality-board'
import { computed } from 'vue'

interface Props {
  /** 近 8 周发现与销号数据 */
  points: QualityBoardTrendPoint[]
}

const props = defineProps<Props>()

const WIDTH = 640
const HEIGHT = 240
const PADDING = { top: 16, right: 16, bottom: 34, left: 34 }
const BAR_WIDTH = 14
const BAR_GAP = 4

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

function groupCenter(index: number) {
  return PADDING.left + (plotWidth * (index + 0.5)) / props.points.length
}

function yAt(value: number) {
  return PADDING.top + plotHeight - (plotHeight * value) / axisMax.value
}

function barHeight(value: number) {
  return (plotHeight * value) / axisMax.value
}
</script>

<template>
  <div class="trend-bars">
    <svg
      class="trend-bars__svg"
      :viewBox="`0 0 ${WIDTH} ${HEIGHT}`"
      role="img"
      aria-label="近 8 周发现与销号趋势"
    >
      <g class="trend-bars__grid">
        <line
          v-for="tick in yTicks"
          :key="`grid-${tick}`"
          :x1="PADDING.left"
          :x2="WIDTH - PADDING.right"
          :y1="yAt(tick)"
          :y2="yAt(tick)"
        />
      </g>

      <g class="trend-bars__axis">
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
          :x="groupCenter(index)"
          :y="HEIGHT - 12"
          text-anchor="middle"
        >
          {{ point.label }}
        </text>
      </g>

      <g>
        <template v-for="(point, index) in points" :key="point.label">
          <rect
            class="trend-bars__bar trend-bars__bar--found"
            :x="groupCenter(index) - BAR_GAP / 2 - BAR_WIDTH"
            :y="yAt(point.found)"
            :width="BAR_WIDTH"
            :height="barHeight(point.found)"
            rx="2"
          />
          <rect
            class="trend-bars__bar trend-bars__bar--closed"
            :x="groupCenter(index) + BAR_GAP / 2"
            :y="yAt(point.closed)"
            :width="BAR_WIDTH"
            :height="barHeight(point.closed)"
            rx="2"
          />
        </template>
      </g>
    </svg>

    <div class="trend-bars__legend">
      <span class="trend-bars__legend-item">
        <i class="trend-bars__legend-dot trend-bars__legend-dot--found" />
        发现问题
      </span>
      <span class="trend-bars__legend-item">
        <i class="trend-bars__legend-dot trend-bars__legend-dot--closed" />
        完成销号
      </span>
    </div>
  </div>
</template>

<style scoped lang="scss">
.trend-bars {
  display: flex;
  flex-direction: column;
  gap: 4px;
  justify-content: center;
  min-height: 220px;
}

.trend-bars__svg {
  width: 100%;
  height: auto;
}

.trend-bars__grid line {
  stroke: var(--color-border-light);
  stroke-width: 1;
}

.trend-bars__axis text {
  fill: var(--color-text-placeholder);
  font-size: 11px;
}

.trend-bars__bar--found {
  fill: var(--chart-5);
}

.trend-bars__bar--closed {
  fill: var(--chart-1);
}

.trend-bars__legend {
  display: flex;
  gap: 18px;
  justify-content: center;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.trend-bars__legend-item {
  display: flex;
  gap: 6px;
  align-items: center;
}

.trend-bars__legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}

.trend-bars__legend-dot--found {
  background: var(--chart-5);
}

.trend-bars__legend-dot--closed {
  background: var(--chart-1);
}
</style>
