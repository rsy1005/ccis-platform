<script setup lang="ts">
import type { ExpertFilter, MemberStatus, OrgMember } from '@/shared/api/organizations-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import {
  MEMBER_EXPERT_OPTIONS,
  MEMBER_STATUS_META,
  MEMBER_STATUS_OPTIONS,
} from '@/features/county-critical-care/organizations/constants/org-options'
import { batchMemberStatus, fetchOrgMembers } from '@/shared/api/organizations-api'

const props = defineProps<{
  orgId: string
}>()

const emit = defineEmits<{
  changed: []
}>()

const list = ref<OrgMember[]>([])
const loading = ref(false)
const keyword = ref('')
const status = ref<MemberStatus | ''>('')
const expert = ref<ExpertFilter>('')
const selectedRows = ref<OrgMember[]>([])

const pagination = usePagination({ pageSize: 10 })
const { pageNum, pageSize, total, params, setTotal, resetPage, onPageChange, onPageSizeChange } =
  pagination

/** 在职状态元信息，供表格列渲染使用 */
function memberStatusMeta(status: MemberStatus) {
  return MEMBER_STATUS_META[status]
}

async function load() {
  if (!props.orgId) {
    list.value = []
    selectedRows.value = []
    setTotal(0)
    return
  }
  loading.value = true
  try {
    const result = await fetchOrgMembers({
      orgId: props.orgId,
      keyword: keyword.value,
      status: status.value,
      expert: expert.value,
      ...params.value,
    })
    list.value = result.list
    selectedRows.value = []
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
  expert.value = ''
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

function handleSelectionChange(rows: OrgMember[]) {
  selectedRows.value = rows
}

async function applyStatus(nextStatus: MemberStatus) {
  if (selectedRows.value.length === 0) {
    ElMessage.warning('请先选择需要设置的成员')
    return
  }
  const label = MEMBER_STATUS_META[nextStatus].label
  try {
    await ElMessageBox.confirm(
      `确认将选中的 ${selectedRows.value.length} 名成员设为「${label}」？`,
      '批量设置在职状态',
      { type: 'warning', confirmButtonText: '确认设置', cancelButtonText: '取消' },
    )
  } catch {
    return
  }
  await batchMemberStatus(
    selectedRows.value.map((row) => row.id),
    nextStatus,
  )
  ElMessage.success('成员在职状态已更新（演示）')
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
  <div class="org-member-panel">
    <div class="org-member-panel__toolbar">
      <el-input
        v-model="keyword"
        class="org-member-panel__search"
        clearable
        placeholder="姓名 / 手机号 / 科室"
        @keyup.enter="searchNow"
      />
      <el-select
        v-model="status"
        class="org-member-panel__filter"
        placeholder="全部在职状态"
        clearable
        @change="searchNow"
      >
        <el-option
          v-for="item in MEMBER_STATUS_OPTIONS"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </el-select>
      <el-select
        v-model="expert"
        class="org-member-panel__filter"
        placeholder="全部人员"
        clearable
        @change="searchNow"
      >
        <el-option
          v-for="item in MEMBER_EXPERT_OPTIONS"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </el-select>
      <el-button @click="searchNow">查询</el-button>
      <el-button @click="resetFilters">重置</el-button>
      <div class="org-member-panel__batch">
        <el-button type="success" plain @click="applyStatus('ACTIVE')">批量设为在职</el-button>
        <el-button type="info" plain @click="applyStatus('INACTIVE')">批量设为离职</el-button>
      </div>
    </div>

    <el-table
      v-loading="loading"
      :data="list"
      size="small"
      border
      empty-text="暂无成员"
      @selection-change="handleSelectionChange"
    >
      <el-table-column type="selection" width="42" />
      <el-table-column prop="name" label="姓名" width="100" />
      <el-table-column prop="departmentName" label="所属科室" min-width="140" />
      <el-table-column prop="title" label="职称" width="100" />
      <el-table-column label="专家" width="72">
        <template #default="{ row }">
          <el-tag v-if="row.isExpert" size="small" type="warning" effect="plain">专家</el-tag>
          <span v-else class="org-member-panel__plain">—</span>
        </template>
      </el-table-column>
      <el-table-column prop="phone" label="手机号" width="130" />
      <el-table-column prop="joinedAt" label="入职时间" width="110" />
      <el-table-column label="在职状态" width="96">
        <template #default="{ row }">
          <el-tag size="small" :type="memberStatusMeta(row.status).tag" effect="plain">
            {{ memberStatusMeta(row.status).label }}
          </el-tag>
        </template>
      </el-table-column>
    </el-table>

    <div class="org-member-panel__pager">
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
  </div>
</template>

<style scoped lang="scss">
.org-member-panel {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
}

.org-member-panel__toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  align-items: center;
}

.org-member-panel__search {
  width: 220px;
}

.org-member-panel__filter {
  width: 150px;
}

.org-member-panel__plain {
  color: var(--color-text-disabled);
}

.org-member-panel__batch {
  margin-left: auto;
  display: flex;
  gap: var(--spacing-sm);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}

.org-member-panel__pager {
  display: flex;
  justify-content: flex-end;
}
</style>
