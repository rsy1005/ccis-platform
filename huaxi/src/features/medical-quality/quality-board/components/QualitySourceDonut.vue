<script setup lang="ts">
import type { QualitySourceKey, QualitySourceSlice } from '../types/quality-board'
import { computed } from 'vue'
import { QUALITY_SOURCE_LABELS } from '../constants/quality-board-theme'

interface Props {
  /** 问题来源分布 */
  slices: QualitySourceSlice[]
}

const props = defineProps<Props>()

/** 来源对应的图表色（与业务统计页保持一致） */
const SOURCE_COLORS: Record<QualitySourceKey, string> = {
  'rule-warning': 'var(--chart-3)',
  'green-channel': 'var(--chart-5)',
  'qc-inspection': 'var(--chart-1)',
  complaint: 'var(--chart-4)',
  manual: 'var(--chart-7)',
}

const total = computed(() => props.slices.reduce((sum, item) => sum + item.value, 0))

const donutBackground = computed(() => {
  if (!total.value) {
    return 'var(--color-bg-hover)'
  }
  let start = 0
  const segments = props.slices.map((item) => {
    const end = start + (item.value / total.value) * 100
    const segment = `${SOURCE_COLORS[item.source]} ${start}% ${end}%`
    start = end
    return segment
  })
  return `conic-gradient(${segments.join(', ')})`
})
</script>

<template>
  <div class="source-donut">
    <div
      class="source-donut__ring"
      :style="{ background: donutBackground }"
      role="img"
      aria-label="问题来源分布环形图"
    />

    <ul class="source-donut__legend">
      <li v-for="item in slices" :key="item.source" class="source-donut__legend-item">
        <i class="source-donut__dot" :style="{ background: SOURCE_COLORS[item.source] }" />
        {{ QUALITY_SOURCE_LABELS[item.source] }}
      </li>
    </ul>
  </div>
</template>

<style scoped lang="scss">
.source-donut {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 16px;
  align-items: center;
  justify-content: center;
  min-height: 220px;
}

.source-donut__ring {
  position: relative;
  flex: none;
  width: clamp(180px, 60%, 280px);
  aspect-ratio: 1;
  border-radius: 50%;
}

.source-donut__ring::after {
  position: absolute;
  inset: 22%;
  background: var(--color-bg-container);
  border-radius: 50%;
  content: '';
}

.source-donut__legend {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  justify-content: center;
  margin: 0;
  padding: 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  list-style: none;
}

.source-donut__legend-item {
  display: flex;
  gap: 6px;
  align-items: center;
}

.source-donut__dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}
</style>
