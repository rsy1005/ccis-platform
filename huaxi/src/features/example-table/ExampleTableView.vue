<script setup lang="ts">
import type { UploadFile } from 'element-plus'
import type { ExampleQuery, ExampleRow } from '@/shared/api/example-table-api'
import { ElMessage } from 'element-plus'
import { ref } from 'vue'
import { useDict } from '@/composables/useDict'
import { useExport } from '@/composables/useExport'
import { useImport } from '@/composables/useImport'
import { useTable } from '@/composables/useTable'
import ExampleDetailDialog from '@/features/example-table/components/ExampleDetailDialog.vue'
import { fetchExampleList, importExampleFile } from '@/shared/api/example-table-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'
import { formatMoney } from '@/utils/format-money'

const { label: statusLabel, color: statusColor, options: statusOptions } = useDict('user_status')
const { loading: exportLoading, download } = useExport()
const { loading: importLoading, importFile } = useImport()

const {
  loading,
  list,
  query,
  pageNum,
  pageSize,
  total,
  search,
  searchDebounced,
  reset,
  refresh,
  handlePageChange,
  handlePageSizeChange,
} = useTable<ExampleRow, ExampleQuery>({
  defaultQuery: {
    keyword: '',
    status: '',
  },
  fetchFn: (params) => fetchExampleList(params),
})

const dialogVisible = ref(false)
const currentId = ref<number | null>(null)

function statusTag(row: ExampleRow) {
  const color = statusColor(row.status)
  if (color === 'green') {
    return 'success'
  }
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'blue') {
    return 'primary'
  }
  return 'info'
}

function amountText(row: ExampleRow) {
  return formatMoney(row.amount)
}

function createdText(row: ExampleRow) {
  return formatDate(row.createdAt)
}

function openDetail(row: ExampleRow) {
  currentId.value = row.id
  dialogVisible.value = true
}

async function handleExport() {
  const header = '名称,状态,金额,创建时间'
  const lines = list.value.map((row) =>
    [row.name, statusLabel(row.status), amountText(row), createdText(row)].join(','),
  )
  const content = [header, ...lines].join('\n')
  await download(
    async () => new Blob([content], { type: 'text/csv;charset=utf-8' }),
    'example-table.csv',
  )
}

async function handleImport(uploadFile: UploadFile) {
  const raw = uploadFile.raw
  if (!raw) {
    return
  }
  await importFile(raw, async (file) => {
    const name = await importExampleFile(file)
    ElMessage.success(`已提交 ${name}`)
  })
}
</script>

<template>
  <section class="example-page">
    <h1 class="page-title">列表示例</h1>
    <SearchForm @search="search" @reset="reset">
      <el-form-item label="名称">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="请输入名称"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="状态">
        <el-select v-model="query.status" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in statusOptions"
            :key="String(item.value)"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </SearchForm>
    <DataTable
      class="example-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <template #toolbar>
        <span v-permission="'example:create'">
          <el-upload :auto-upload="false" :show-file-list="false" :on-change="handleImport">
            <el-button :loading="importLoading" type="primary"> 导入 </el-button>
          </el-upload>
        </span>
        <el-button :loading="exportLoading" @click="handleExport"> 导出当前页 </el-button>
      </template>
      <el-table-column prop="name" label="名称" min-width="160" />
      <el-table-column label="状态" width="120">
        <template #default="{ row }">
          <el-tag :type="statusTag(row)">
            {{ statusLabel(row.status) }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="金额" min-width="140">
        <template #default="{ row }">
          {{ amountText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="创建时间" min-width="180">
        <template #default="{ row }">
          {{ createdText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="120" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openDetail(row)"> 详情 </el-button>
        </template>
      </el-table-column>
    </DataTable>
    <ExampleDetailDialog v-model="dialogVisible" :row-id="currentId" @refreshed="refresh" />
  </section>
</template>

<style scoped lang="scss">
.example-page {
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}

.example-page__table {
  flex: 1;
}
</style>
