<script setup lang="ts">
import type { QualitySource, QualitySourceSlice } from '../types/quality-board'
import { computed } from 'vue'

interface Props {
  /** 问题来源分布 */
  slices: QualitySourceSlice[]
}

const props = defineProps<Props>()

/** 来源对应的图表色（与业务统计页保持一致） */
const SOURCE_COLORS: Record<QualitySource, string> = {
  规则预警: 'var(--chart-3)',
  绿色通道超时: 'var(--chart-5)',
  质控检查: 'var(--chart-1)',
  投诉反馈: 'var(--chart-4)',
  人工登记: 'var(--chart-7)',
}

const total = computed(() => props.slices.reduce((sum, item) => sum + item.value, 0))

const donutBackground = computed(() => {
  if (!total.value) {
    return 'var(--color-bg-hover)'
  }
  let start = 0
  const segments = props.slices.map((item) => {
    const end = start + (item.value / total.value) * 100
    const segment = `${SOURCE_COLORS[item.label]} ${start}% ${end}%`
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
      <li v-for="item in slices" :key="item.label" class="source-donut__legend-item">
        <i class="source-donut__dot" :style="{ background: SOURCE_COLORS[item.label] }" />
        {{ item.label }}
      </li>
    </ul>
  </div>
</template>

<style scoped lang="scss">
.source-donut {
  display: flex;
  flex-direction: column;
  gap: 20px;
  align-items: center;
  justify-content: center;
  min-height: 220px;
}

.source-donut__ring {
  position: relative;
  width: 150px;
  height: 150px;
  border-radius: 50%;
}

.source-donut__ring::after {
  position: absolute;
  inset: 32px;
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
