<script setup lang="ts">
import type { QualityStatusSlice } from '../types/quality-statistics'
import { computed } from 'vue'

interface Props {
  /** 问题状态分布 */
  slices: QualityStatusSlice[]
}

const props = defineProps<Props>()

/** 与状态语义对应的图表色 */
const COLORS = ['var(--chart-1)', 'var(--chart-5)', 'var(--chart-7)', 'var(--chart-4)']

const total = computed(() => props.slices.reduce((sum, item) => sum + item.value, 0))

const pieBackground = computed(() => {
  if (!total.value) {
    return 'var(--color-bg-hover)'
  }
  let start = 0
  const segments = props.slices.map((item, index) => {
    const end = start + (item.value / total.value) * 100
    const segment = `${COLORS[index % COLORS.length]} ${start}% ${end}%`
    start = end
    return segment
  })
  return `conic-gradient(${segments.join(', ')})`
})
</script>

<template>
  <div class="status-pie">
    <div
      class="status-pie__circle"
      :style="{ background: pieBackground }"
      role="img"
      aria-label="问题状态分布饼图"
    />

    <ul class="status-pie__legend">
      <li v-for="(item, index) in slices" :key="item.label" class="status-pie__legend-item">
        <i class="status-pie__dot" :style="{ background: COLORS[index % COLORS.length] }" />
        {{ item.label }}
      </li>
    </ul>
  </div>
</template>

<style scoped lang="scss">
.status-pie {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 16px;
  align-items: center;
  justify-content: center;
  min-height: 220px;
}

.status-pie__circle {
  flex: none;
  width: clamp(180px, 60%, 280px);
  aspect-ratio: 1;
  border-radius: 50%;
  box-shadow: inset 0 0 0 1px var(--color-shadow-soft);
}

.status-pie__legend {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 18px;
  justify-content: center;
  margin: 0;
  padding: 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  list-style: none;
}

.status-pie__legend-item {
  display: flex;
  gap: 6px;
  align-items: center;
}

.status-pie__dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}
</style>
