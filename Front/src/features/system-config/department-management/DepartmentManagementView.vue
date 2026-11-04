<script setup lang="ts">
import type {
  DepartmentChiefOption,
  DepartmentDetail,
  DepartmentOrgOption,
  DepartmentQuery,
  DepartmentRow,
  DepartmentStatus,
  DepartmentType,
} from '@/shared/api/department-management-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref } from 'vue'
import { useTable } from '@/composables/useTable'
import DepartmentFormDialog from '@/features/system-config/department-management/components/DepartmentFormDialog.vue'
import {
  DEPARTMENT_STATUS_META,
  DEPARTMENT_STATUS_OPTIONS,
  DEPARTMENT_TYPE_META,
  DEPARTMENT_TYPE_OPTIONS,
} from '@/features/system-config/department-management/constants/department-options'
import {
  fetchDepartmentChiefs,
  fetchDepartmentDetail,
  fetchDepartmentList,
  fetchDepartmentOrgs,
  toggleDepartmentStatus,
} from '@/shared/api/department-management-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'

const orgs = ref<DepartmentOrgOption[]>([])
const chiefOptions = ref<DepartmentChiefOption[]>([])
const formVisible = ref(false)
const editingDepartment = ref<DepartmentDetail | null>(null)
const editingId = ref('')

const {
  loading,
  list,
  query,
  pageNum,
  pageSize,
  total,
  search,
  searchDebounced,
  refresh,
  handlePageChange,
  handlePageSizeChange,
} = useTable<DepartmentRow, DepartmentQuery>({
  defaultQuery: { orgId: '', keyword: '', type: '', status: '' },
  fetchFn: (params) => fetchDepartmentList(params),
  immediate: false,
})

const currentOrgName = computed(
  () => orgs.value.find((org) => org.id === query.value.orgId)?.name ?? '',
)

onMounted(async () => {
  orgs.value = await fetchDepartmentOrgs()
  if (orgs.value.length === 0) {
    return
  }
  query.value.orgId = orgs.value[0].id
  await loadChiefOptions()
  await refresh()
})

async function loadChiefOptions() {
  chiefOptions.value = query.value.orgId ? await fetchDepartmentChiefs(query.value.orgId) : []
}

async function handleOrgChange() {
  await loadChiefOptions()
  await search()
}

async function handleReset() {
  query.value.keyword = ''
  query.value.type = ''
  query.value.status = ''
  await search()
}

function openCreate() {
  if (!query.value.orgId) {
    ElMessage.warning('请先选择所属机构')
    return
  }
  editingDepartment.value = null
  formVisible.value = true
}

async function openEdit(row: DepartmentRow) {
  if (editingId.value) {
    return
  }
  editingId.value = row.id
  try {
    editingDepartment.value = await fetchDepartmentDetail(row.id)
    formVisible.value = true
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '科室详情加载失败')
  } finally {
    editingId.value = ''
  }
}

async function handleToggle(row: DepartmentRow) {
  const next: DepartmentStatus = row.status === 'ENABLED' ? 'DISABLED' : 'ENABLED'
  if (next === 'DISABLED') {
    try {
      await ElMessageBox.confirm(
        `停用后「${row.name}」将从各类下拉中隐藏，确认停用？`,
        '停用科室',
        { type: 'warning', confirmButtonText: '停用', cancelButtonText: '取消' },
      )
    } catch {
      return
    }
  }
  try {
    await toggleDepartmentStatus(row.id, next)
    ElMessage.success(next === 'DISABLED' ? '科室已停用（演示）' : '科室已启用（演示）')
    await refresh()
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '状态更新失败')
  }
}

async function handleSaved() {
  await loadChiefOptions()
  await refresh()
}

function typeMeta(type: DepartmentType) {
  return DEPARTMENT_TYPE_META[type]
}

function statusMeta(status: DepartmentStatus) {
  return DEPARTMENT_STATUS_META[status]
}

function updatedText(row: DepartmentRow) {
  return formatDate(row.updatedAt, 'YYYY-MM-DD HH:mm')
}
</script>

<template>
  <section class="feature-page department-page">
    <header class="department-page__head">
      <h1 class="page-title">科室管理</h1>
      <span class="department-page__hint">维护机构科室、负责人与启停状态</span>
    </header>

    <SearchForm @search="search" @reset="handleReset">
      <el-form-item label="所属机构">
        <el-select
          v-model="query.orgId"
          class="department-page__org"
          placeholder="请选择机构"
          @change="handleOrgChange"
        >
          <el-option v-for="org in orgs" :key="org.id" :label="org.name" :value="org.id" />
        </el-select>
      </el-form-item>
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="科室名称 / 编码"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="科室类型">
        <el-select v-model="query.type" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in DEPARTMENT_TYPE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="状态">
        <el-select v-model="query.status" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in DEPARTMENT_STATUS_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
    </SearchForm>

    <DataTable
      class="department-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <template #toolbar>
        <el-button type="primary" @click="openCreate"> 新增科室 </el-button>
      </template>
      <el-table-column label="科室名称" min-width="160">
        <template #default="{ row }">
          <span class="cell-name">{{ row.name }}</span>
        </template>
      </el-table-column>
      <el-table-column label="科室编码" min-width="140">
        <template #default="{ row }">
          <span class="cell-code">{{ row.code || '—' }}</span>
        </template>
      </el-table-column>
      <el-table-column label="科室类型" min-width="110">
        <template #default="{ row }">
          <el-tag :type="typeMeta(row.type).tag" effect="light">
            {{ typeMeta(row.type).label }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="负责人" min-width="100">
        <template #default="{ row }">
          {{ row.chiefName || '—' }}
        </template>
      </el-table-column>
      <el-table-column label="成员数" width="90" align="right">
        <template #default="{ row }">
          {{ row.memberCount }}
        </template>
      </el-table-column>
      <el-table-column label="科室性质" min-width="140">
        <template #default="{ row }">
          <div class="cell-flags">
            <el-tag v-if="row.isPublic" type="success" effect="plain" size="small">公共</el-tag>
            <el-tag v-if="row.isWorkUnit" type="warning" effect="plain">工作单位</el-tag>
            <span v-if="!row.isPublic && !row.isWorkUnit" class="cell-empty">—</span>
          </div>
        </template>
      </el-table-column>
      <el-table-column prop="sortNo" label="排序" width="80" align="right" />
      <el-table-column label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="statusMeta(row.status).tag" effect="plain">
            {{ statusMeta(row.status).label }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="更新时间" min-width="150">
        <template #default="{ row }">
          {{ updatedText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="150" fixed="right">
        <template #default="{ row }">
          <div class="row-actions">
            <el-button link type="primary" :loading="editingId === row.id" @click="openEdit(row)">
              编辑
            </el-button>
            <el-button
              link
              :type="row.status === 'ENABLED' ? 'info' : 'success'"
              @click="handleToggle(row)"
            >
              {{ row.status === 'ENABLED' ? '停用' : '启用' }}
            </el-button>
          </div>
        </template>
      </el-table-column>
    </DataTable>

    <DepartmentFormDialog
      v-model="formVisible"
      :org-id="query.orgId"
      :org-name="currentOrgName"
      :department="editingDepartment"
      :chief-options="chiefOptions"
      @saved="handleSaved"
    />
  </section>
</template>

<style scoped lang="scss">
.department-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.department-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.department-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.department-page__org {
  width: 200px;
}

.department-page__table {
  flex: 1;
}

.cell-name {
  font-weight: 500;
  color: var(--color-text);
}

.cell-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  color: var(--color-text-secondary);
}

.cell-flags {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-xs);
}

.cell-empty {
  color: var(--color-text-placeholder);
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-sm);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}
</style>
