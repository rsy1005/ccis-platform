<script setup lang="ts">
import type { WarningFunnelStep } from '../types/warning-overview'
import { computed } from 'vue'

interface Props {
  /** 漏斗阶段，按触发→确认→处置→闭环排列 */
  steps: WarningFunnelStep[]
}

const props = defineProps<Props>()

const total = computed(() => props.steps[0]?.value ?? 0)

/** 区间宽度按触发量折算，环比为相邻阶段转化率 */
const items = computed(() =>
  props.steps.map((step, index) => {
    const base = props.steps[index - 1]?.value ?? step.value
    return {
      ...step,
      width: total.value ? Math.max((step.value / total.value) * 100, 8) : 0,
      conversion: base ? Math.round((step.value / base) * 1000) / 10 : 0,
    }
  }),
)

/** 总闭环率 = 已闭环 / 触发预警 */
const closeRate = computed(() => {
  const last = props.steps.at(-1)?.value ?? 0
  return total.value ? Math.round((last / total.value) * 1000) / 10 : 0
})
</script>

<template>
  <div class="funnel">
    <ul class="funnel__list">
      <li v-for="(item, index) in items" :key="item.key" class="funnel__item">
        <div class="funnel__head">
          <span class="funnel__name">{{ item.name }}</span>
          <span class="funnel__value">{{ item.value }} 条</span>
        </div>
        <div class="funnel__track">
          <span class="funnel__bar" :style="{ width: `${item.width}%` }" />
        </div>
        <div class="funnel__meta">
          <span>占触发量 {{ item.width.toFixed(1) }}%</span>
          <span v-if="index > 0" class="funnel__conversion"> 环节转化 {{ item.conversion }}% </span>
        </div>
      </li>
    </ul>

    <div class="funnel__footer">
      <span class="funnel__footer-label">总闭环率</span>
      <span class="funnel__footer-value">{{ closeRate }}%</span>
      <span class="funnel__footer-hint">目标值 ≥ 80%</span>
    </div>
  </div>
</template>

<style scoped lang="scss">
.funnel {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.funnel__list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  margin: 0;
  padding: 0;
  list-style: none;
}

.funnel__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 6px;
}

.funnel__name {
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.funnel__value {
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.funnel__track {
  height: 10px;
  overflow: hidden;
  background: var(--color-bg-muted);
  border-radius: 999px;
}

.funnel__bar {
  display: block;
  height: 100%;
  background: linear-gradient(90deg, var(--color-primary-light), var(--color-primary));
  border-radius: 999px;
}

.funnel__meta {
  display: flex;
  justify-content: space-between;
  margin-top: 4px;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.funnel__conversion {
  color: var(--color-text-secondary);
}

.funnel__footer {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  padding-top: var(--spacing-md);
  border-top: 1px dashed var(--color-border-light);
}

.funnel__footer-label {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.funnel__footer-value {
  color: var(--color-primary);
  font-size: 20px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.funnel__footer-hint {
  margin-left: auto;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}
</style>
