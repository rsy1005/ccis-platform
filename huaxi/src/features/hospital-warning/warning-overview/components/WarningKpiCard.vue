<script setup lang="ts">
import type { WarningKpiItem } from '../types/warning-overview'

interface Props {
  /** 指标列表 */
  items: WarningKpiItem[]
}

defineProps<Props>()

function deltaClass(delta: number) {
  if (delta > 0) {
    return 'warning-kpi__delta--up'
  }
  if (delta < 0) {
    return 'warning-kpi__delta--down'
  }
  return 'warning-kpi__delta--flat'
}
</script>

<template>
  <ul class="warning-kpi">
    <li
      v-for="item in items"
      :key="item.key"
      class="warning-kpi__item"
      :class="`warning-kpi__item--${item.tone}`"
    >
      <div class="warning-kpi__head">
        <span class="warning-kpi__label">{{ item.label }}</span>
        <el-tag size="small" effect="plain" round>{{ item.hint }}</el-tag>
      </div>
      <div class="warning-kpi__value">
        <span class="warning-kpi__number">{{ item.value }}</span>
        <span class="warning-kpi__unit">{{ item.unit }}</span>
      </div>
      <div class="warning-kpi__delta" :class="deltaClass(item.delta)">
        <span v-if="item.delta > 0">▲</span>
        <span v-else-if="item.delta < 0">▼</span>
        <span v-else>—</span>
        <span>环比 {{ Math.abs(item.delta) }}%</span>
      </div>
    </li>
  </ul>
</template>

<style scoped>
.warning-kpi {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: var(--spacing-lg);
  margin: 0;
  padding: 0;
  list-style: none;
}

.warning-kpi__item {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-sm);
  border-left: 3px solid var(--color-border-strong);
}

.warning-kpi__item--danger {
  border-left-color: var(--color-danger);
}

.warning-kpi__item--warning {
  border-left-color: var(--color-warning);
}

.warning-kpi__item--success {
  border-left-color: var(--color-success);
}

.warning-kpi__item--primary {
  border-left-color: var(--color-primary);
}

.warning-kpi__item--info {
  border-left-color: var(--color-info);
}

.warning-kpi__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
}

.warning-kpi__label {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.warning-kpi__value {
  display: flex;
  gap: var(--spacing-xs);
  align-items: baseline;
  margin-top: var(--spacing-sm);
}

.warning-kpi__number {
  font-size: 28px;
  font-weight: 600;
  line-height: 1.2;
  color: var(--color-text);
}

.warning-kpi__unit {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.warning-kpi__delta {
  display: flex;
  gap: var(--spacing-xs);
  align-items: center;
  margin-top: var(--spacing-xs);
  font-size: var(--font-size-xs);
}

.warning-kpi__delta--up {
  color: var(--color-danger);
}

.warning-kpi__delta--down {
  color: var(--color-success);
}

.warning-kpi__delta--flat {
  color: var(--color-text-secondary);
}
</style>
