<script setup lang="ts">
import type { DepartmentStatus, OrgDepartment } from '@/shared/api/organizations-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import OrgDeptDetailDialog from '@/features/county-critical-care/organizations/components/OrgDeptDetailDialog.vue'
import OrgDeptFormDialog from '@/features/county-critical-care/organizations/components/OrgDeptFormDialog.vue'
import {
  DEPARTMENT_STATUS_META,
  DEPARTMENT_STATUS_OPTIONS,
} from '@/features/county-critical-care/organizations/constants/org-options'
import { disableDepartment, fetchDepartments } from '@/shared/api/organizations-api'

const props = defineProps<{
  orgId: string
}>()

const emit = defineEmits<{
  changed: []
}>()

const list = ref<OrgDepartment[]>([])
const loading = ref(false)
const keyword = ref('')
const status = ref<DepartmentStatus | ''>('')

const pagination = usePagination({ pageSize: 10 })
const { pageNum, pageSize, total, params, setTotal, resetPage, onPageChange, onPageSizeChange } =
  pagination

const formVisible = ref(false)
const editingId = ref('')
const detailVisible = ref(false)
const detailId = ref('')

/** 科室状态元信息，供表格列渲染使用 */
function departmentStatusMeta(status: DepartmentStatus) {
  return DEPARTMENT_STATUS_META[status]
}

async function load() {
  if (!props.orgId) {
    list.value = []
    setTotal(0)
    return
  }
  loading.value = true
  try {
    const result = await fetchDepartments({
      orgId: props.orgId,
      keyword: keyword.value,
      status: status.value,
      ...params.value,
    })
    list.value = result.list
    setTotal(result.total)
  } finally {
    loading.value = false
  }
}

/** 筛选条件变化回到第一页重新请求 */
function searchNow() {
  resetPage()
  void load()
}

function resetFilters() {
  keyword.value = ''
  status.value = ''
  searchNow()
}

function handlePageChange(page: number) {
  onPageChange(page)
  void load()
}

function handlePageSizeChange(size: number) {
  onPageSizeChange(size)
  void load()
}

function hasQualification(dept: OrgDepartment) {
  return dept.qualification && dept.qualification !== '已设科室'
}

function openForm(row: OrgDepartment) {
  editingId.value = row.id
  formVisible.value = true
}

function openDetail(row: OrgDepartment) {
  detailId.value = row.id
  detailVisible.value = true
}

async function handleDisable(row: OrgDepartment) {
  try {
    await ElMessageBox.confirm(
      `确认停用科室「${row.name}」？停用后该科室将不再参与协作。`,
      '停用科室',
      { type: 'warning', confirmButtonText: '停用', cancelButtonText: '取消' },
    )
  } catch {
    return
  }
  await disableDepartment(row.id)
  ElMessage.success('科室已停用（演示）')
  await load()
  emit('changed')
}

async function handleSaved() {
  await load()
  emit('changed')
}

watch(
  () => props.orgId,
  () => {
    resetPage()
    void load()
  },
)

onMounted(() => {
  void load()
})
</script>

<template>
  <div class="org-dept-panel">
    <div class="org-dept-panel__toolbar">
      <el-input
        v-model="keyword"
        class="org-dept-panel__search"
        clearable
        placeholder="科室名称 / 科主任"
        @keyup.enter="searchNow"
      />
      <el-select
        v-model="status"
        class="org-dept-panel__filter"
        placeholder="全部状态"
        clearable
        @change="searchNow"
      >
        <el-option
          v-for="item in DEPARTMENT_STATUS_OPTIONS"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </el-select>
      <el-button @click="searchNow">查询</el-button>
      <el-button @click="resetFilters">重置</el-button>
    </div>

    <el-table v-loading="loading" :data="list" size="small" border empty-text="暂无科室">
      <el-table-column prop="name" label="科室名称" min-width="140" />
      <el-table-column prop="chief" label="科主任" width="100" />
      <el-table-column label="医护人数" width="96" align="right">
        <template #default="{ row }">{{ row.memberCount }} 人</template>
      </el-table-column>
      <el-table-column label="科室资质" min-width="160">
        <template #default="{ row }">
          <el-tag v-if="hasQualification(row)" size="small" type="warning" effect="plain">
            {{ row.qualification }}
          </el-tag>
          <span v-else>{{ row.qualification || '已设科室' }}</span>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="90">
        <template #default="{ row }">
          <el-tag size="small" :type="departmentStatusMeta(row.status).tag" effect="plain">
            {{ departmentStatusMeta(row.status).label }}
          </el-tag>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="176" fixed="right">
        <template #default="{ row }">
          <div class="org-dept-panel__actions">
            <el-button link type="primary" @click="openDetail(row)">详情</el-button>
            <el-button link type="primary" @click="openForm(row)">修改</el-button>
            <el-button
              link
              type="danger"
              :disabled="row.status === 'DISABLED'"
              @click="handleDisable(row)"
            >
              停用
            </el-button>
          </div>
        </template>
      </el-table-column>
    </el-table>

    <div class="org-dept-panel__pager">
      <el-pagination
        background
        layout="total, sizes, prev, pager, next"
        :total="total"
        :current-page="pageNum"
        :page-size="pageSize"
        :page-sizes="[10, 20, 50]"
        @current-change="handlePageChange"
        @size-change="handlePageSizeChange"
      />
    </div>

    <OrgDeptFormDialog
      v-model="formVisible"
      :org-id="props.orgId"
      :department-id="editingId"
      @saved="handleSaved"
    />
    <OrgDeptDetailDialog v-model="detailVisible" :department-id="detailId" />
  </div>
</template>

<style scoped lang="scss">
.org-dept-panel {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.org-dept-panel__toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  align-items: center;
}

.org-dept-panel__search {
  width: 220px;
}

.org-dept-panel__filter {
  width: 140px;
}

.org-dept-panel__create {
  margin-left: auto;
}

.org-dept-panel__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-sm);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}

.org-dept-panel__pager {
  display: flex;
  justify-content: flex-end;
}
</style>
