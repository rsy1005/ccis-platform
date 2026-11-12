<!-- 通用组件 专家操作日志弹窗 · 展示信息修改 / 账号变更 / 状态调整记录，支持关键词检索与分页 -->
<script setup lang="ts">
import type { ExpertLogQuery, ExpertLogRow } from '@/shared/api/expert-management-api'
import { computed } from 'vue'
import { useTable } from '@/composables/useTable'
import { fetchExpertLogs } from '@/shared/api/expert-management-api'
import DataTable from '@/shared/ui/DataTable.vue'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const { loading, list, query, pageNum, pageSize, total, search, handlePageChange } =
  useTable<ExpertLogRow, ExpertLogQuery>({
    defaultQuery: { keyword: '' },
    fetchFn: (params) => fetchExpertLogs(params),
  })

function timeText(row: ExpertLogRow) {
  return formatDate(row.createdAt, 'YYYY-MM-DD HH:mm')
}
</script>

<template>
  <el-dialog v-model="visible" title="操作日志" width="760px" top="6vh">
    <div class="expert-logs__bar">
      <el-input
        v-model="query.keyword"
        class="expert-logs__input"
        clearable
        placeholder="专家姓名 / 操作类型 / 详情"
        @keyup.enter="search"
      />
      <el-button type="primary" @click="search">查询</el-button>
    </div>

    <DataTable
      class="expert-logs__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
    >
      <el-table-column label="时间" min-width="150">
        <template #default="{ row }">
          {{ timeText(row) }}
        </template>
      </el-table-column>
      <el-table-column prop="expertName" label="专家" min-width="100" />
      <el-table-column prop="action" label="操作" min-width="110">
        <template #default="{ row }">
          <el-tag size="small" effect="plain">{{ row.action }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="detail" label="详情" min-width="240" show-overflow-tooltip />
      <el-table-column prop="operator" label="操作人" min-width="110" />
    </DataTable>
  </el-dialog>
</template>

<style scoped lang="scss">
.expert-logs__bar {
  display: flex;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-md);
}

.expert-logs__input {
  width: 320px;
}

.expert-logs__table {
  --el-dialog-content-height: auto;
}
</style>
