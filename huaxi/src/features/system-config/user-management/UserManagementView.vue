<script setup lang="ts">
import type { RoleTagType } from '@/features/system-config/user-management/constants/user-role'
import type { UserQuery, UserRow, UserStatus } from '@/shared/api/user-management-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ref } from 'vue'
import { useTable } from '@/composables/useTable'
import UserCreateDialog from '@/features/system-config/user-management/components/UserCreateDialog.vue'
import UserDetailDrawer from '@/features/system-config/user-management/components/UserDetailDrawer.vue'
import UserEditDialog from '@/features/system-config/user-management/components/UserEditDialog.vue'
import UserResetPasswordDialog from '@/features/system-config/user-management/components/UserResetPasswordDialog.vue'
import {
  ROLE_META,
  ROLE_OPTIONS,
} from '@/features/system-config/user-management/constants/user-role'
import { deleteUser, fetchUserList, toggleUserStatus } from '@/shared/api/user-management-api'
import DataTable from '@/shared/ui/DataTable.vue'
import SearchForm from '@/shared/ui/SearchForm.vue'
import { formatDate } from '@/utils/format-date'

const STATUS_META: Record<UserStatus, { label: string; tag: 'success' | 'info' }> = {
  0: { label: '禁用', tag: 'info' },
  1: { label: '启用', tag: 'success' },
}

const STATUS_OPTIONS = [
  { value: 1, label: '启用' },
  { value: 0, label: '禁用' },
]

const createVisible = ref(false)
const editVisible = ref(false)
const detailVisible = ref(false)
const resetVisible = ref(false)
const currentUser = ref<UserRow | null>(null)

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
} = useTable<UserRow, UserQuery>({
  defaultQuery: { keyword: '', role: '', status: '' },
  fetchFn: (params) => fetchUserList(params),
})

function roleMeta(row: UserRow): { label: string; tag: RoleTagType } {
  return ROLE_META[row.role] ?? { label: row.role, tag: 'info' }
}

function statusMeta(row: UserRow) {
  return STATUS_META[row.status]
}

function lastLoginText(row: UserRow) {
  return row.lastLoginAt ? formatDate(row.lastLoginAt, 'YYYY-MM-DD HH:mm') : '—'
}

function createdText(row: UserRow) {
  return formatDate(row.createdAt, 'YYYY-MM-DD')
}

function openCreate() {
  createVisible.value = true
}

function openReset(row: UserRow) {
  currentUser.value = row
  resetVisible.value = true
}

function openEdit(row: UserRow) {
  currentUser.value = row
  editVisible.value = true
}

function openDetail(row: UserRow) {
  currentUser.value = row
  detailVisible.value = true
}

async function handleToggle(row: UserRow) {
  const next = row.status === 1 ? 0 : 1
  await toggleUserStatus(row.id, next)
  ElMessage.success(next === 1 ? '已启用（演示）' : '已停用（演示）')
  await refresh()
}

async function handleDelete(row: UserRow) {
  try {
    await ElMessageBox.confirm(
      `确认删除用户「${row.name}（${row.username}）」？删除后不可恢复。`,
      '删除用户',
      { type: 'warning', confirmButtonText: '删除', cancelButtonText: '取消' },
    )
  } catch {
    return
  }
  await deleteUser(row.id)
  ElMessage.success('用户已删除（演示）')
  await refresh()
}
</script>

<template>
  <section class="feature-page user-page">
    <header class="user-page__head">
      <h1 class="page-title">用户管理</h1>
      <span class="user-page__hint">管理系统账号，支持新增、删除与重置密码</span>
    </header>

    <SearchForm @search="search" @reset="reset">
      <el-form-item label="关键词">
        <el-input
          v-model="query.keyword"
          clearable
          placeholder="账号 / 姓名 / 手机号"
          @input="searchDebounced"
        />
      </el-form-item>
      <el-form-item label="角色">
        <el-select v-model="query.role" clearable placeholder="全部" @change="search">
          <el-option
            v-for="item in ROLE_OPTIONS"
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
      class="user-page__table"
      :data="list"
      :loading="loading"
      :total="total"
      :page-num="pageNum"
      :page-size="pageSize"
      @page-change="handlePageChange"
      @page-size-change="handlePageSizeChange"
    >
      <template #toolbar>
        <el-button type="primary" @click="openCreate"> 新增用户 </el-button>
      </template>
      <el-table-column label="账号" min-width="130">
        <template #default="{ row }">
          <span class="cell-account">{{ row.username }}</span>
        </template>
      </el-table-column>
      <el-table-column prop="name" label="姓名" min-width="110" />
      <el-table-column prop="phone" label="手机号" min-width="130" />
      <el-table-column label="角色" min-width="120">
        <template #default="{ row }">
          <el-tag :type="roleMeta(row).tag" effect="light">{{ roleMeta(row).label }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="dept" label="科室" min-width="140" />
      <el-table-column label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="statusMeta(row).tag" effect="plain">{{ statusMeta(row).label }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="最近登录" min-width="150">
        <template #default="{ row }">
          {{ lastLoginText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="创建时间" min-width="120">
        <template #default="{ row }">
          {{ createdText(row) }}
        </template>
      </el-table-column>
      <el-table-column label="操作" width="280" fixed="right">
        <template #default="{ row }">
          <div class="row-actions">
            <el-button link type="primary" @click="openDetail(row)"> 详情 </el-button>
            <el-button link type="primary" @click="openEdit(row)"> 编辑 </el-button>
            <el-button
              link
              :type="row.status === 1 ? 'info' : 'success'"
              @click="handleToggle(row)"
            >
              {{ row.status === 1 ? '停用' : '启用' }}
            </el-button>
            <el-button link type="primary" @click="openReset(row)"> 重置密码 </el-button>
            <el-button link type="danger" @click="handleDelete(row)"> 删除 </el-button>
          </div>
        </template>
      </el-table-column>
    </DataTable>

    <UserCreateDialog v-model="createVisible" @created="refresh" />
    <UserEditDialog v-model="editVisible" :row="currentUser" @updated="refresh" />
    <UserDetailDrawer v-model="detailVisible" :row="currentUser" />
    <UserResetPasswordDialog v-model="resetVisible" :row="currentUser" @reset="refresh" />
  </section>
</template>

<style scoped lang="scss">
.user-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.user-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.user-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.user-page__table {
  flex: 1;
}

.cell-account {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  color: var(--color-text);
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
