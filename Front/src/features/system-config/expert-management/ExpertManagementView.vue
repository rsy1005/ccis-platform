<script setup lang="ts">
import type { ExpertTitleTagType } from '@/features/system-config/expert-management/constants/expert-title'
import type { ExpertQuery, ExpertRow, ExpertStatus } from '@/shared/api/expert-management-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ref } from 'vue'
import { useTable } from '@/composables/useTable'
import ExpertAccountDialog from '@/features/system-config/expert-management/components/ExpertAccountDialog.vue'
import ExpertCreateDialog from '@/features/system-config/expert-management/components/ExpertCreateDialog.vue'
import ExpertDetailDialog from '@/features/system-config/expert-management/components/ExpertDetailDialog.vue'
import ExpertEditDialog from '@/features/system-config/expert-management/components/ExpertEditDialog.vue'
import ExpertLogsDialog from '@/features/system-config/expert-management/components/ExpertLogsDialog.vue'
import {
  EXPERT_TITLE_META,
  EXPERT_TITLE_OPTIONS,
} from '@/features/system-config/expert-management/constants/expert-title'
import { EXPERT_WORK_STATUS_META } from '@/features/system-config/expert-management/constants/expert-work-status'
import {
  deleteExpert,
  fetchExpertList,
  toggleExpertStatus,
  toggleExpertWorkStatus,
} from '@/shared/api/expert-management-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'

const STATUS_META: Record<ExpertStatus, { label: string; tag: 'success' | 'info' }> = {
  0: { label: '停用', tag: 'info' },
  1: { label: '在册', tag: 'success' },
}

const STATUS_OPTIONS = [
  { value: 1, label: '在册' },
  { value: 0, label: '停用' },
]

const createVisible = ref(false)
const editVisible = ref(false)
const detailVisible = ref(false)
const accountVisible = ref(false)
const logsVisible = ref(false)
const currentExpert = ref<ExpertRow | null>(null)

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
} = useTable<ExpertRow, ExpertQuery>({
  defaultQuery: { keyword: '', dept: '', title: '', status: '' },
  fetchFn: async (params) => {
    const result = await fetchExpertList(params)
    // 开发调试：打印接口返回的原始数据，对接真实后端后可移除（项目 eslint 仅放行 warn/error）
    console.warn('[专家管理] GET /experts 请求参数:', params)
    console.warn('[专家管理] GET /experts 响应数据:', result)
    return result
  },
})

function titleMeta(row: ExpertRow): { label: string; tag: ExpertTitleTagType } {
  return EXPERT_TITLE_META[row.title] ?? { label: row.title, tag: 'info' }
}

function statusMeta(row: ExpertRow) {
  return STATUS_META[row.status]
}

function workStatusMeta(row: ExpertRow) {
  return EXPERT_WORK_STATUS_META[row.workStatus]
}

function createdText(row: ExpertRow) {
  return formatDate(row.createdAt, 'YYYY-MM-DD')
}

function openCreate() {
  createVisible.value = true
}

function openEdit(row: ExpertRow) {
  currentExpert.value = row
  editVisible.value = true
}

function openDetail(row: ExpertRow) {
  currentExpert.value = row
  detailVisible.value = true
}

function openAccount(row: ExpertRow) {
  currentExpert.value = row
  accountVisible.value = true
}

async function handleToggleStatus(row: ExpertRow) {
  const next: ExpertStatus = row.status === 1 ? 0 : 1
  await toggleExpertStatus(row.id, next)
  ElMessage.success(next === 1 ? '已恢复在册，账号同步启用（演示）' : '已停用，账号同步禁用（演示）')
  await refresh()
}

async function handleToggleWorkStatus(row: ExpertRow) {
  await toggleExpertWorkStatus(row.id)
  ElMessage.success('工作状态已切换（演示）')
  await refresh()
}

async function handleDelete(row: ExpertRow) {
  try {
    await ElMessageBox.confirm(
      `确认删除专家「${row.name}（${row.hospital || '未填写机构'}）」？关联登录账号将同步删除，操作不可恢复。`,
      '删除专家',
      { type: 'warning', confirmButtonText: '删除', cancelButtonText: '取消' },
    )
  } catch {
    return
  }
  await deleteExpert(row.id)
  ElMessage.success('专家及其关联账号已删除（演示）')
  await refresh()
}
</script>

<template>
  <section class="feature-page expert-page">
    <header class="expert-page__head">
      <h1 class="page-title">专家管理</h1>
      <span class="expert-page__hint">
        维护专家档案与登录账号（一一对应），支持工作状态切换与操作日志审计
      </span>
    </header>

    <SearchForm @search="search" @reset="reset">
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="姓名 / 手机号 / 擅长方向"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="科室">
        <el-input v-model="query.dept" clearable placeholder="如 急诊科" @input="searchDebounced" />
      </el-form-item>
      <el-form-item label="职称">
        <el-select v-model="query.title" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in EXPERT_TITLE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="状态">
        <el-select v-model="query.status" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in STATUS_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </SearchForm>

    <DataTable
      class="expert-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <template #toolbar>
        <el-button type="primary" @click="openCreate"> 新增专家 </el-button>
        <el-button @click="logsVisible = true"> 操作日志 </el-button>
      </template>
      <el-table-column label="姓名" min-width="100">
        <template #default="{ row }">
          <span class="cell-name">{{ row.name }}</span>
        </template>
      </el-table-column>
      <el-table-column label="登录账号" min-width="120">
        <template #default="{ row }">
          <template v-if="row.account">
            <span class="cell-account">{{ row.account.username }}</span>
            <el-tag
              v-if="!row.account.enabled"
              class="cell-account__tag"
              type="danger"
              size="small"
              effect="plain"
            >
              已禁用
            </el-tag>
          </template>
          <span v-else class="cell-muted">未开通</span>
        </template>
      </el-table-column>
      <el-table-column prop="phone" label="手机号" min-width="125" />
      <el-table-column label="职称" min-width="115">
        <template #default="{ row }">
          <el-tag :type="titleMeta(row).tag" effect="light">{{ titleMeta(row).label }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="dept" label="科室" min-width="110">
        <template #default="{ row }">
          {{ row.dept || '—' }}
        </template>
      </el-table-column>
      <el-table-column prop="hospital" label="所属机构" min-width="150" show-overflow-tooltip>
        <template #default="{ row }">
          {{ row.hospital || '—' }}
        </template>
      </el-table-column>
      <el-table-column label="工作状态" width="130">
        <template #default="{ row }">
          <el-tag :type="workStatusMeta(row).tag" effect="light">
            {{ workStatusMeta(row).label }}
          </el-tag>
          <el-button
            class="work-toggle"
            link
            type="primary"
            size="small"
            @click="handleToggleWorkStatus(row)"
          >
            切换
          </el-button>
        </template>
      </el-table-column>
      <el-table-column prop="specialty" label="擅长方向" min-width="180" show-overflow-tooltip>
        <template #default="{ row }">
          {{ row.specialty || '—' }}
        </template>
      </el-table-column>
      <el-table-column label="在册状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusMeta(row).tag" effect="plain">{{ statusMeta(row).label }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="创建时间" min-width="105">
        <template #default="{ row }">
          {{ createdText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="250" fixed="right">
        <template #default="{ row }">
          <div class="row-actions">
            <el-button link type="primary" @click="openDetail(row)"> 详情 </el-button>
            <el-button link type="primary" @click="openEdit(row)"> 编辑 </el-button>
            <el-button link type="primary" @click="openAccount(row)"> 账号 </el-button>
            <el-button
              link
              :type="row.status === 1 ? 'info' : 'success'"
              @click="handleToggleStatus(row)"
            >
              {{ row.status === 1 ? '停用' : '恢复' }}
            </el-button>
            <el-button link type="danger" @click="handleDelete(row)"> 删除 </el-button>
          </div>
        </template>
      </el-table-column>
    </DataTable>

    <ExpertCreateDialog v-model="createVisible" @created="refresh" />
    <ExpertEditDialog v-model="editVisible" :row="currentExpert" @updated="refresh" />
    <ExpertDetailDialog v-model="detailVisible" :row="currentExpert" />
    <ExpertAccountDialog v-model="accountVisible" :row="currentExpert" @changed="refresh" />
    <ExpertLogsDialog v-model="logsVisible" />
  </section>
</template>

<style scoped lang="scss">
.expert-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.expert-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.expert-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.expert-page__table {
  flex: 1;
}

.cell-name {
  color: var(--color-text);
  font-weight: 600;
}

.cell-account {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  color: var(--color-text);
}

.cell-account__tag {
  margin-left: 4px;
}

.cell-muted {
  color: var(--color-text-placeholder);
}

.work-toggle {
  margin-left: 6px;
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-xs);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}
</style>
