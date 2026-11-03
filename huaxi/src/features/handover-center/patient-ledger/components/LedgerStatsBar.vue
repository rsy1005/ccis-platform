<script setup lang="ts">
import type { UnitStats } from '@/shared/api/handover-api'
import { computed } from 'vue'

type LedgerFilter = 'ALL' | 'EXISTING' | 'ADMITTED' | 'LEFT'

const props = defineProps<{
  stats: UnitStats | null
  beds: number
  filter: LedgerFilter
  loading: boolean
}>()

const emit = defineEmits<{
  select: [filter: LedgerFilter]
}>()

interface StatItem {
  key: LedgerFilter
  label: string
  value: number
  tone?: 'danger'
}

const items = computed<StatItem[]>(() => {
  const stats = props.stats
  return [
    { key: 'EXISTING', label: '原有', value: stats?.existing ?? 0 },
    { key: 'ADMITTED', label: '新入', value: stats?.admitted ?? 0 },
    { key: 'LEFT', label: '离开', value: stats?.left ?? 0 },
    {
      key: 'ALL',
      label: '现有',
      value: stats?.current ?? 0,
      tone: overBeds() ? 'danger' : undefined,
    },
  ]
})

function overBeds() {
  return Boolean(props.stats && props.beds > 0 && props.stats.current > props.beds)
}

function select(filter: LedgerFilter) {
  emit('select', filter === props.filter ? 'ALL' : filter)
}
</script>

<template>
  <section v-loading="props.loading" class="stats-bar">
    <button
      v-for="item in items"
      :key="item.key"
      type="button"
      class="stat-card"
      :class="[
        { 'is-active': props.filter === item.key },
        item.tone === 'danger' ? 'stat-card--danger' : '',
      ]"
      @click="select(item.key)"
    >
      <span class="stat-card__label">
        {{ item.label }}
        <span v-if="item.key !== 'ALL'" class="stat-card__filter">筛选</span>
      </span>
      <span class="stat-card__value">{{ item.value }}</span>
      <span v-if="item.key === 'ALL'" class="stat-card__beds" :class="{ 'is-over': overBeds() }">
        允许床位 {{ props.beds || '—' }}
        <template v-if="overBeds()"> · 已超出</template>
      </span>
    </button>
  </section>
</template>

<style scoped lang="scss">
.stats-bar {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: var(--spacing-md);
}

.stat-card {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px var(--spacing-lg);
  font: inherit;
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    border-color 0.15s,
    box-shadow 0.15s;
}

.stat-card:hover {
  border-color: var(--color-primary-light);
  box-shadow: var(--shadow-sm);
}

.stat-card.is-active {
  background: var(--color-bg-active);
  border-color: var(--color-primary);
}

.stat-card--danger {
  border-color: var(--color-danger);
}

.stat-card__label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.stat-card__filter {
  padding: 0 4px;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-sm);
}

.stat-card__value {
  font-size: 26px;
  font-weight: 700;
  line-height: 1.1;
  color: var(--color-primary);
}

.stat-card--danger .stat-card__value {
  color: var(--color-danger);
}

.stat-card__beds {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.stat-card__beds.is-over {
  color: var(--color-danger);
}
</style>
