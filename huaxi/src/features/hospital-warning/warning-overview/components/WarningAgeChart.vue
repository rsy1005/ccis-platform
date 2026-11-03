<script setup lang="ts">
import type { WarningAgeBucket } from '../types/warning-overview'
import { computed } from 'vue'

interface Props {
  /** 年龄段分布 */
  buckets: WarningAgeBucket[]
}

const props = defineProps<Props>()

/** 绘图区尺寸 */
const WIDTH = 300
const HEIGHT = 96

const maxValue = computed(() => Math.max(...props.buckets.map((item) => item.value), 1))

const points = computed(() =>
  props.buckets.map((item, index) => {
    const x = props.buckets.length > 1 ? (index / (props.buckets.length - 1)) * WIDTH : WIDTH / 2
    const y = HEIGHT - (item.value / maxValue.value) * (HEIGHT - 8)
    return { x, y, value: item.value }
  }),
)

const linePath = computed(() => {
  const list = points.value
  if (!list.length) {
    return ''
  }
  let path = `M ${list[0].x} ${list[0].y}`
  for (let index = 1; index < list.length; index += 1) {
    const prev = list[index - 1]
    const current = list[index]
    const dx = (current.x - prev.x) / 2
    path += ` C ${prev.x + dx} ${prev.y}, ${current.x - dx} ${current.y}, ${current.x} ${current.y}`
  }
  return path
})

const areaPath = computed(() => `${linePath.value} L ${WIDTH} ${HEIGHT} L 0 ${HEIGHT} Z`)
</script>

<template>
  <div class="age">
    <svg
      class="age__chart"
      :viewBox="`0 0 ${WIDTH} ${HEIGHT}`"
      preserveAspectRatio="none"
      role="img"
      aria-label="危重患者年龄分布"
    >
      <defs>
        <linearGradient id="warning-age-fill" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="var(--chart-4)" stop-opacity="0.55" />
          <stop offset="100%" stop-color="var(--chart-4)" stop-opacity="0.12" />
        </linearGradient>
      </defs>
      <line
        v-for="tick in [0.25, 0.5, 0.75]"
        :key="tick"
        x1="0"
        :y1="HEIGHT * tick"
        :x2="WIDTH"
        :y2="HEIGHT * tick"
        stroke="var(--color-border-light)"
        stroke-dasharray="3 3"
      />
      <path :d="areaPath" fill="url(#warning-age-fill)" />
      <path
        :d="linePath"
        fill="none"
        stroke="var(--chart-4)"
        stroke-width="2"
        vector-effect="non-scaling-stroke"
      />
      <circle
        v-for="(point, index) in points"
        :key="index"
        :cx="point.x"
        :cy="point.y"
        r="5"
        fill="transparent"
      >
        <title>{{ buckets[index].label }}：{{ point.value }} 人</title>
      </circle>
    </svg>

    <ul class="age__labels">
      <li v-for="item in buckets" :key="item.label" class="age__label">
        <span>{{ item.label }}</span>
        <strong>{{ item.value }}</strong>
      </li>
    </ul>
  </div>
</template>

<style scoped lang="scss">
.age {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.age__chart {
  width: 100%;
  height: 118px;
}

.age__labels {
  display: flex;
  margin: 0;
  padding: 0;
  list-style: none;
}

.age__label {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 1px;
  align-items: center;
  color: var(--color-text-placeholder);
  font-size: 9px;
}

.age__label strong {
  color: var(--color-text-secondary);
  font-size: 10px;
  font-variant-numeric: tabular-nums;
}
</style>
