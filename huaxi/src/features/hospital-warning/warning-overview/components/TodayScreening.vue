<script setup lang="ts">
import type { WarningTodayStat } from '../types/warning-overview'

interface Props {
  /** 今日筛查指标 */
  items: WarningTodayStat[]
}

defineProps<Props>()
</script>

<template>
  <ul class="today">
    <li
      v-for="item in items"
      :key="item.key"
      class="today__item"
      :class="`today__item--${item.tone}`"
    >
      <span class="today__label">{{ item.label }}</span>
      <span class="today__value">
        {{ item.value }}
        <em v-if="item.unit" class="today__unit">{{ item.unit }}</em>
      </span>
    </li>
  </ul>
</template>

<style scoped lang="scss">
.today {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.today__item {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px;
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
  border-left: 2px solid var(--color-border-strong);
}

.today__item--primary {
  border-left-color: var(--color-primary);
}

.today__item--info {
  border-left-color: var(--color-info);
}

.today__item--danger {
  border-left-color: var(--color-danger);
}

.today__item--success {
  border-left-color: var(--color-success);
}

.today__item--warning {
  border-left-color: var(--color-warning);
}

.today__label {
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.today__value {
  color: var(--color-text);
  font-size: 18px;
  font-weight: 700;
  line-height: 1.2;
  font-variant-numeric: tabular-nums;
}

.today__unit {
  margin-left: 2px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-style: normal;
  font-weight: 400;
}

@media (width <= 420px) {
  .today {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
