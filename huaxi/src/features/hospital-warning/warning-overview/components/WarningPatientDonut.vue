<script setup lang="ts">
import type { WarningPatientAnalysis } from '../types/warning-overview'
import { computed } from 'vue'

interface Props {
  /** 近 30 日患者分析 */
  data: WarningPatientAnalysis
}

const props = defineProps<Props>()

/** 类别对应的图表色 */
const CATEGORY_COLORS: Record<string, string> = {
  news: 'var(--chart-1)',
  'lab-critical': 'var(--chart-3)',
  vasoactive: 'var(--chart-5)',
  coagulation: 'var(--chart-4)',
}

function colorOf(key: string) {
  return CATEGORY_COLORS[key] ?? 'var(--chart-8)'
}

const total = computed(
  () => props.data.total || props.data.categories.reduce((sum, item) => sum + item.value, 0),
)

const donutBackground = computed(() => {
  if (!total.value) {
    return 'var(--color-bg-hover)'
  }
  let start = 0
  const segments = props.data.categories.map((item) => {
    const end = start + (item.value / total.value) * 100
    const segment = `${colorOf(item.key)} ${start}% ${end}%`
    start = end
    return segment
  })
  return `conic-gradient(${segments.join(', ')})`
})

function percentOf(value: number) {
  return total.value ? Math.round((value / total.value) * 100) : 0
}
</script>

<template>
  <div class="donut">
    <div class="donut__ring-wrap">
      <div
        class="donut__ring"
        :style="{ background: donutBackground }"
        role="img"
        aria-label="近 30 日预警患者类别分布"
      />
      <div class="donut__center">
        <strong class="donut__total">{{ total }}</strong>
        <span class="donut__total-label">预警总数</span>
      </div>
    </div>

    <ul class="donut__legend">
      <li v-for="item in data.categories" :key="item.key" class="donut__legend-item">
        <i class="donut__dot" :style="{ background: colorOf(item.key) }" />
        <span class="donut__legend-name">{{ item.name }}</span>
        <strong class="donut__legend-value">{{ item.value }}</strong>
        <span class="donut__legend-percent">{{ percentOf(item.value) }}%</span>
      </li>
    </ul>

    <p class="donut__foot">更新于 {{ data.updatedAt }}</p>
  </div>
</template>

<style scoped lang="scss">
.donut {
  display: flex;
  flex-direction: column;
  gap: 10px;
  align-items: center;
}

.donut__ring-wrap {
  position: relative;
  width: 158px;
  height: 158px;
}

.donut__ring {
  width: 100%;
  height: 100%;
  border-radius: 50%;
}

.donut__ring::after {
  position: absolute;
  inset: 34px;
  background: var(--color-bg-container);
  border-radius: 50%;
  content: '';
}

.donut__center {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
  align-items: center;
  justify-content: center;
}

.donut__total {
  color: var(--color-text);
  font-size: 30px;
  font-weight: 700;
  line-height: 1.1;
  font-variant-numeric: tabular-nums;
}

.donut__total-label {
  color: var(--color-text-placeholder);
  font-size: 10px;
}

.donut__legend {
  display: flex;
  flex-direction: column;
  gap: 6px;
  width: 100%;
  margin: 0;
  padding: 0;
  list-style: none;
}

.donut__legend-item {
  display: flex;
  gap: 6px;
  align-items: center;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.donut__dot {
  flex: 0 0 auto;
  width: 8px;
  height: 8px;
  border-radius: 2px;
}

.donut__legend-name {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.donut__legend-value {
  color: var(--color-text);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.donut__legend-percent {
  width: 34px;
  color: var(--color-text-placeholder);
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.donut__foot {
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: 10px;
}
</style>
