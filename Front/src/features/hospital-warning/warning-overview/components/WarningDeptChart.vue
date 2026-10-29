<script setup lang="ts">
import type { WarningDeptItem } from '../types/warning-overview'

interface Props {
  /** 科室预警数据 */
  items: WarningDeptItem[]
}

defineProps<Props>()
</script>

<template>
  <el-table :data="items" style="width: 100%" :show-overflow-tooltip="true">
    <el-table-column prop="name" label="科室" min-width="120" />
    <el-table-column label="预警总数" width="92" align="right">
      <template #default="{ row }: { row: WarningDeptItem }">
        <span class="warning-dept__total">{{ row.total }}</span>
      </template>
    </el-table-column>
    <el-table-column label="高危" width="72" align="right">
      <template #default="{ row }: { row: WarningDeptItem }">
        <span class="warning-dept__critical">{{ row.critical }}</span>
      </template>
    </el-table-column>
    <el-table-column label="待处置" width="80" align="right" prop="pending" />
    <el-table-column label="处置率" min-width="150">
      <template #default="{ row }: { row: WarningDeptItem }">
        <el-progress
          :percentage="row.handledRate"
          :stroke-width="8"
          :color="row.handledRate >= 90 ? 'var(--color-success)' : 'var(--color-warning)'"
        />
      </template>
    </el-table-column>
  </el-table>
</template>

<style scoped>
.warning-dept__total {
  font-weight: 600;
}

.warning-dept__critical {
  font-weight: 600;
  color: var(--color-danger);
}
</style>
