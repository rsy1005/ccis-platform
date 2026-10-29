<script setup lang="ts">
import type { WarningLedgerRow } from '../types/warning-overview'
import { formatDate } from '@/utils/format-date'
import {
  WARNING_SEVERITY_LABELS,
  WARNING_SEVERITY_TAG_TYPES,
  WARNING_STATUS_LABELS,
  WARNING_STATUS_TAG_TYPES,
} from '../constants/warning-theme'

interface Props {
  /** 台账列表 */
  rows: WarningLedgerRow[]
  /** 是否加载中 */
  loading: boolean
}

defineProps<Props>()

const emit = defineEmits<{
  /** 点击预警编号，前往消息中心查看预警消息 */
  openWarning: []
}>()
</script>

<template>
  <el-table v-loading="loading" :data="rows" style="width: 100%" :show-overflow-tooltip="true">
    <el-table-column label="预警编号" width="180">
      <template #default="{ row }: { row: WarningLedgerRow }">
        <button type="button" class="warning-ledger__link" @click="emit('openWarning')">
          {{ row.warningNo }}
        </button>
      </template>
    </el-table-column>
    <el-table-column label="等级" width="86" align="center">
      <template #default="{ row }: { row: WarningLedgerRow }">
        <el-tag size="small" :type="WARNING_SEVERITY_TAG_TYPES[row.severity]" effect="light">
          {{ WARNING_SEVERITY_LABELS[row.severity] }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="departmentName" label="来源科室" min-width="130" />
    <el-table-column prop="warningName" label="预警项目" min-width="140" />
    <el-table-column label="处置状态" width="96" align="center">
      <template #default="{ row }: { row: WarningLedgerRow }">
        <el-tag size="small" :type="WARNING_STATUS_TAG_TYPES[row.status]" effect="plain">
          {{ WARNING_STATUS_LABELS[row.status] }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column prop="handlerName" label="处置人" width="96" />
    <el-table-column label="触发时间" width="150">
      <template #default="{ row }: { row: WarningLedgerRow }">
        {{ formatDate(row.triggeredAt) }}
      </template>
    </el-table-column>
    <el-table-column label="处置时间" width="150">
      <template #default="{ row }: { row: WarningLedgerRow }">
        {{ row.handledAt ? formatDate(row.handledAt) : '—' }}
      </template>
    </el-table-column>
  </el-table>
</template>

<style scoped>
.warning-ledger__link {
  padding: 0;
  color: var(--color-primary);
  font: inherit;
  background: transparent;
  border: none;
  cursor: pointer;
}

.warning-ledger__link:hover {
  text-decoration: underline;
}
</style>
