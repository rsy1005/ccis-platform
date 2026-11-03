<script setup lang="ts">
import type {
  ExaminationRecord,
  SummaryTone,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

defineProps<{
  records: ExaminationRecord[]
  loading: boolean
}>()

const STATUS_TONES: Record<string, SummaryTone> = {
  已出报告: 'green',
  待出报告: 'orange',
  已申请: 'blue',
}
</script>

<template>
  <div v-loading="loading" class="exam-panel">
    <div v-if="records.length > 0" class="exam-panel__table">
      <el-table :data="records" row-key="id" border>
        <el-table-column label="时间" width="150">
          <template #default="{ row }">
            {{ formatDate(row.examinedAt, 'YYYY-MM-DD HH:mm') }}
          </template>
        </el-table-column>
        <el-table-column prop="category" label="类别" width="90" />
        <el-table-column prop="examName" label="检查项目" min-width="160" />
        <el-table-column prop="departmentName" label="执行科室" width="140" />
        <el-table-column label="结论摘要" min-width="260">
          <template #default="{ row }">
            {{ row.conclusion || '—' }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="110">
          <template #default="{ row }">
            <span class="pill" :class="`pill--${STATUS_TONES[row.status]}`">{{ row.status }}</span>
          </template>
        </el-table-column>
      </el-table>
    </div>
    <DetailEmpty v-else-if="!loading" description="暂无检查记录" />
  </div>
</template>

<style scoped lang="scss">
.exam-panel {
  min-height: 120px;
}

.exam-panel__table {
  overflow: hidden;
  border-radius: var(--border-radius-lg);
}

.exam-panel__table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.exam-panel__table :deep(.el-table th.el-table__cell) {
  height: 44px;
  padding: 8px 0;
  font-weight: 600;
}

.exam-panel__table :deep(.el-table td.el-table__cell) {
  padding: 14px 0;
}

.exam-panel__table :deep(.el-table .cell) {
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

.pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}
</style>
