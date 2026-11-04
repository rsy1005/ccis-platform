<script setup lang="ts">
import type { PatientSummaryRecordItem } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  /** 摘要接口 blocks.TREATMENT（含处置与用药记录），最多 5 条 */
  items: PatientSummaryRecordItem[]
  truncated: boolean
  loading: boolean
}>()
</script>

<template>
  <div v-loading="loading" class="treatment-panel">
    <p v-if="truncated" class="panel-hint">摘要仅返回最近 5 条处置记录</p>
    <div v-if="items.length > 0" class="treatment-panel__table">
      <el-table :data="items" row-key="id" border>
        <el-table-column label="处置时间" width="150">
          <template #default="{ row }">
            {{ row.occurredAt ? formatDate(row.occurredAt, 'YYYY-MM-DD HH:mm') : '—' }}
          </template>
        </el-table-column>
        <el-table-column prop="title" label="处置项目" min-width="180" />
        <el-table-column label="处置内容" min-width="260">
          <template #default="{ row }">
            {{ row.content || '—' }}
          </template>
        </el-table-column>
        <el-table-column label="来源" width="120">
          <template #default="{ row }">
            <span class="pill pill--blue">{{ row.sourceSystem }}</span>
          </template>
        </el-table-column>
      </el-table>
    </div>
    <DetailEmpty v-else-if="!loading" description="暂无处置记录" />
  </div>
</template>

<style scoped lang="scss">
.treatment-panel {
  min-height: 120px;
}

.panel-hint {
  margin: 0 0 var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.treatment-panel__table {
  overflow: hidden;
  border-radius: var(--border-radius-lg);
}

.treatment-panel__table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.treatment-panel__table :deep(.el-table th.el-table__cell) {
  height: 44px;
  padding: 8px 0;
  font-weight: 600;
}

.treatment-panel__table :deep(.el-table td.el-table__cell) {
  padding: 14px 0;
}

.treatment-panel__table :deep(.el-table .cell) {
  padding: 0 12px;
  line-height: 1.5;
  word-break: break-word;
}

.pill {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}
</style>
