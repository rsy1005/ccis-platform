<script setup lang="ts">
import type { DepartmentRunRow } from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { computed } from 'vue'

const props = defineProps<{
  rows: DepartmentRunRow[]
}>()

const emit = defineEmits<{
  /** 点击科室，打开科室详情抽屉 */
  departmentClick: [departmentKey: string]
  /** 查看全部预警消息 */
  alertsClick: []
}>()

const ranking = computed(() =>
  [...props.rows]
    .filter((row) => row.alerts > 0)
    .sort((a, b) => b.alerts - a.alerts)
    .slice(0, 5),
)

const maxAlerts = computed(() => ranking.value[0]?.alerts ?? 1)

const totalAlerts = computed(() => props.rows.reduce((sum, row) => sum + row.alerts, 0))
</script>

<template>
  <section class="panel">
    <header class="panel__head">
      <h2 class="panel__title">科室预警排行</h2>
      <span class="panel__badge">{{ totalAlerts }} 条</span>
    </header>

    <div class="rank-list">
      <button
        v-for="(row, index) in ranking"
        :key="row.key"
        type="button"
        class="rank"
        @click="emit('departmentClick', row.key)"
      >
        <span class="rank__no" :class="{ 'rank__no--top': index < 3 }">{{ index + 1 }}</span>
        <span class="rank__body">
          <span class="rank__line">
            <span class="rank__name">{{ row.name }}</span>
            <span class="rank__count">{{ row.alerts }}</span>
          </span>
          <span class="rank__bar">
            <span
              class="rank__fill"
              :style="{ width: `${Math.round((row.alerts / maxAlerts) * 100)}%` }"
            />
          </span>
        </span>
      </button>
      <p v-if="!ranking.length" class="empty">暂无未结科室预警</p>
    </div>

    <button type="button" class="panel__foot" @click="emit('alertsClick')">
      查看全部预警消息 →
    </button>
  </section>
</template>

<style scoped lang="scss">
.panel {
  padding: 14px 16px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.panel__head {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  justify-content: space-between;
}

.panel__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.panel__title::before {
  width: 3px;
  height: 13px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.panel__badge {
  padding: 1px 7px;
  color: var(--color-danger);
  font-size: 10px;
  font-variant-numeric: tabular-nums;
  background: var(--color-danger-bg);
  border-radius: 999px;
}

.rank-list {
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin-top: 8px;
}

.rank {
  display: flex;
  gap: 8px;
  align-items: flex-start;
  width: 100%;
  padding: 7px 4px;
  font: inherit;
  text-align: left;
  background: transparent;
  border: none;
  border-radius: var(--border-radius-sm);
  cursor: pointer;
  transition: background-color 0.16s ease;
}

.rank:hover {
  background: var(--color-bg-muted);
}

.rank__no {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 16px;
  height: 16px;
  margin-top: 1px;
  color: var(--color-text-placeholder);
  font-size: 9px;
  font-weight: 600;
  background: var(--color-bg-hover);
  border-radius: 4px;
}

.rank__no--top {
  color: var(--color-text-inverse);
  background: var(--color-danger);
}

.rank__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.rank__line {
  display: flex;
  gap: var(--spacing-sm);
  align-items: baseline;
  justify-content: space-between;
}

.rank__name {
  overflow: hidden;
  color: var(--color-text-secondary);
  font-size: 11px;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.rank__count {
  flex: none;
  color: var(--color-danger);
  font-size: 11px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.rank__bar {
  height: 3px;
  overflow: hidden;
  background: var(--color-bg-hover);
  border-radius: 999px;
}

.rank__fill {
  display: block;
  height: 100%;
  background: linear-gradient(90deg, var(--color-warning), var(--color-danger));
  border-radius: inherit;
}

.empty {
  padding: 12px 0;
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
  text-align: center;
}

.panel__foot {
  width: 100%;
  padding: 8px 0 0;
  margin-top: 6px;
  color: var(--color-primary);
  font: inherit;
  font-size: 10px;
  text-align: right;
  background: transparent;
  border: none;
  border-top: 1px solid var(--color-border-light);
  cursor: pointer;
}

.panel__foot:hover {
  text-decoration: underline;
}
</style>
