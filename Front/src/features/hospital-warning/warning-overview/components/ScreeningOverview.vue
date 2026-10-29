<script setup lang="ts">
import type { WarningScreeningOverview } from '../types/warning-overview'

interface Props {
  /** 筛查概览数据 */
  data: WarningScreeningOverview
}

defineProps<Props>()
</script>

<template>
  <div class="warning-screening">
    <ul class="warning-screening__summary">
      <li class="warning-screening__summary-item">
        <span class="warning-screening__summary-label">在院监测</span>
        <span class="warning-screening__summary-value">{{ data.monitoredCount }}</span>
      </li>
      <li class="warning-screening__summary-item">
        <span class="warning-screening__summary-label">触发预警</span>
        <span class="warning-screening__summary-value warning-screening__summary-value--warning">
          {{ data.triggeredCount }}
        </span>
      </li>
      <li class="warning-screening__summary-item">
        <span class="warning-screening__summary-label">确认人次</span>
        <span class="warning-screening__summary-value warning-screening__summary-value--primary">
          {{ data.confirmedCount }}
        </span>
      </li>
    </ul>

    <el-table :data="data.items" style="width: 100%" :show-overflow-tooltip="true">
      <el-table-column prop="name" label="筛查项目" min-width="150" />
      <el-table-column label="命中人次" width="96" align="right" prop="hits" />
      <el-table-column label="已确认" width="88" align="right" prop="confirmed" />
      <el-table-column label="命中率" min-width="160">
        <template #default="{ row }: { row: WarningScreeningOverview['items'][number] }">
          <el-progress
            :percentage="row.hitRate"
            :stroke-width="8"
            :color="row.hitRate >= 45 ? 'var(--color-danger)' : 'var(--chart-1)'"
          />
        </template>
      </el-table-column>
    </el-table>
  </div>
</template>

<style scoped>
.warning-screening__summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-md);
  margin: 0 0 var(--spacing-lg);
  padding: 0;
  list-style: none;
}

.warning-screening__summary-item {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
  padding: var(--spacing-md);
  background: var(--color-bg-muted);
  border-radius: var(--border-radius-base);
  text-align: center;
}

.warning-screening__summary-label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.warning-screening__summary-value {
  font-size: var(--font-size-xl);
  font-weight: 600;
  color: var(--color-text);
}

.warning-screening__summary-value--warning {
  color: var(--color-warning);
}

.warning-screening__summary-value--primary {
  color: var(--color-primary);
}
</style>
