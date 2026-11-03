<script setup lang="ts">
import type {
  SummaryTone,
  TreatmentRecord,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  records: TreatmentRecord[]
  loading: boolean
}>()

const STATUS_TONES: Record<string, SummaryTone> = {
  已完成: 'green',
  执行中: 'blue',
  待执行: 'orange',
}
</script>

<template>
  <div v-loading="loading" class="treatment-panel">
    <div v-if="records.length > 0" class="treatment-panel__table">
      <el-table :data="records" row-key="id" border>
        <el-table-column label="处置时间" width="150">
          <template #default="{ row }">
            {{ formatDate(row.treatedAt, 'YYYY-MM-DD HH:mm') }}
          </template>
        </el-table-column>
        <el-table-column prop="category" label="类别" width="90" />
        <el-table-column prop="content" label="处置内容" min-width="260" />
        <el-table-column prop="operatorName" label="执行人" width="110" />
        <el-table-column label="状态" width="110">
          <template #default="{ row }">
            <span class="pill" :class="`pill--${STATUS_TONES[row.status]}`">{{ row.status }}</span>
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

.pill--green {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}
</style>
