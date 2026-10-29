<script setup lang="ts">
import type { WarningFocusRow } from '../types/warning-overview'
import { formatDate } from '@/utils/format-date'
import {
  WARNING_GENDER_LABELS,
  WARNING_SEVERITY_LABELS,
  WARNING_SEVERITY_TAG_TYPES,
} from '../constants/warning-theme'

interface Props {
  /** 重点关注患者列表 */
  rows: WarningFocusRow[]
  /** 是否加载中 */
  loading: boolean
}

defineProps<Props>()

const emit = defineEmits<{
  /** 点击患者，打开患者档案 */
  openPatient: [patientId: number]
}>()
</script>

<template>
  <el-table v-loading="loading" :data="rows" style="width: 100%" :show-overflow-tooltip="true">
    <el-table-column label="患者编号" width="180">
      <template #default="{ row }: { row: WarningFocusRow }">
        <button
          type="button"
          class="warning-focus__link"
          @click="emit('openPatient', row.patientId)"
        >
          {{ row.patientNo }}
        </button>
      </template>
    </el-table-column>
    <el-table-column label="姓名" width="96">
      <template #default="{ row }: { row: WarningFocusRow }">
        <button
          type="button"
          class="warning-focus__link"
          @click="emit('openPatient', row.patientId)"
        >
          {{ row.patientName }}
        </button>
        <span class="warning-focus__sub">{{ WARNING_GENDER_LABELS[row.gender] }} · {{ row.age }}岁</span>
      </template>
    </el-table-column>
    <el-table-column prop="departmentName" label="科室" min-width="130" />
    <el-table-column label="床号" width="76">
      <template #default="{ row }: { row: WarningFocusRow }">{{ row.bedNo ?? '—' }}</template>
    </el-table-column>
    <el-table-column prop="warningName" label="预警项目" min-width="140" />
    <el-table-column label="等级" width="86" align="center">
      <template #default="{ row }: { row: WarningFocusRow }">
        <el-tag size="small" :type="WARNING_SEVERITY_TAG_TYPES[row.severity]" effect="light">
          {{ WARNING_SEVERITY_LABELS[row.severity] }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="description" label="预警描述" min-width="240" show-overflow-tooltip />
    <el-table-column label="触发时间" width="150">
      <template #default="{ row }: { row: WarningFocusRow }">
        {{ formatDate(row.triggeredAt) }}
      </template>
    </el-table-column>
    <el-table-column label="状态" width="90" align="center">
      <template #default="{ row }: { row: WarningFocusRow }">
        <el-tag size="small" :type="row.processing ? 'warning' : 'success'" effect="plain">
          {{ row.processing ? '处置中' : '已响应' }}
        </el-tag>
      </template>
    </el-table-column>
  </el-table>
</template>

<style scoped>
.warning-focus__link {
  padding: 0;
  color: var(--color-primary);
  font: inherit;
  background: transparent;
  border: none;
  cursor: pointer;
}

.warning-focus__link:hover {
  text-decoration: underline;
}

.warning-focus__sub {
  margin-left: var(--spacing-xs);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>
