<script setup lang="ts">
import type {
  PermissionModule,
  RolePermissionRow,
} from '@/features/system-config/role-permission/types/role-permission'
import { Refresh, Search } from '@element-plus/icons-vue'
import { computed, onMounted, ref } from 'vue'
import { fetchRolePermissionList } from '@/shared/api/role-permission-api'
import { useUserStore } from '@/stores/user-store'
import RoleCreateDialog from './components/RoleCreateDialog.vue'
import RoleEditDialog from './components/RoleEditDialog.vue'
import RolePermissionDrawer from './components/RolePermissionDrawer.vue'

const rows = ref<RolePermissionRow[]>([])
const loading = ref(false)
const keyword = ref('')
const moduleFilter = ref<PermissionModule | ''>('')
const detailVisible = ref(false)
const currentRole = ref<RolePermissionRow | null>(null)
const createVisible = ref(false)
const editVisible = ref(false)
const editRole = ref<RolePermissionRow | null>(null)

const userStore = useUserStore()
/** 仅系统管理员可新增/编辑角色（权限调整在抽屉内同样仅管理员可操作） */
const canManage = computed(() => userStore.profile?.roleCode === 'ADMIN')

const MODULE_OPTIONS: Array<{ value: PermissionModule | ''; label: string }> = [
  { value: '', label: '全部模块' },
  { value: 'dispatch', label: '急救调度' },
  { value: 'warning', label: '院内预警' },
  { value: 'quality', label: '医疗质控' },
  { value: 'patient', label: '患者管理' },
  { value: 'bed', label: '床位设备' },
  { value: 'system', label: '系统配置' },
]

const visibleRows = computed(() => {
  const text = keyword.value.trim().toLowerCase()
  return rows.value.filter((row) => {
    if (
      moduleFilter.value &&
      !row.permissions.some((code) => code.startsWith(`${moduleFilter.value}:`))
    ) {
      return false
    }
    if (!text) {
      return true
    }
    return `${row.code} ${row.name} ${row.description}`.toLowerCase().includes(text)
  })
})

async function load() {
  loading.value = true
  try {
    rows.value = await fetchRolePermissionList()
  } finally {
    loading.value = false
  }
}

function openDetail(row: RolePermissionRow) {
  currentRole.value = row
  detailVisible.value = true
}

function openEdit(row: RolePermissionRow) {
  editRole.value = row
  editVisible.value = true
}

onMounted(() => {
  void load()
})
</script>

<template>
  <section class="feature-page role-page">
    <header class="role-page__head">
      <h1 class="page-title">角色权限</h1>
      <span class="role-page__hint"> 查看并调整各角色可访问的功能模块与操作，保存后立即生效 </span>
    </header>

    <div class="role-page__filter">
      <el-input
        v-model="keyword"
        class="role-page__search"
        clearable
        placeholder="搜索角色编码或名称"
      >
        <template #prefix>
          <el-icon><Search /></el-icon>
        </template>
      </el-input>
      <el-select v-model="moduleFilter" class="role-page__select" clearable placeholder="全部模块">
        <el-option
          v-for="item in MODULE_OPTIONS"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </el-select>
      <el-button @click="load">
        <el-icon><Refresh /></el-icon>
        刷新
      </el-button>
      <el-button v-if="canManage" type="primary" @click="createVisible = true">
        新增角色
      </el-button>
    </div>

    <el-table v-loading="loading" :data="visibleRows" class="role-page__table">
      <el-table-column prop="code" label="角色编码" width="170">
        <template #default="{ row }: { row: RolePermissionRow }">
          <span class="role-code">{{ row.code }}</span>
        </template>
      </el-table-column>
      <el-table-column prop="name" label="角色名称" width="140" />
      <el-table-column prop="description" label="角色职责" min-width="280" />
      <el-table-column label="权限点" width="100" align="right">
        <template #default="{ row }: { row: RolePermissionRow }">
          {{ row.permissions.length }} 项
        </template>
      </el-table-column>
      <el-table-column prop="userCount" label="用户数" width="90" align="right" />
      <el-table-column prop="updatedAt" label="更新时间" width="150" />
      <el-table-column label="操作" width="150" fixed="right" align="right">
        <template #default="{ row }: { row: RolePermissionRow }">
          <el-button link type="primary" @click="openDetail(row)"> 查看权限 </el-button>
          <el-button v-if="canManage" link type="primary" @click="openEdit(row)">
            编辑
          </el-button>
        </template>
      </el-table-column>
    </el-table>

    <el-empty
      v-if="!visibleRows.length && !loading"
      description="暂无角色权限数据"
      :image-size="60"
    />

    <RolePermissionDrawer v-model="detailVisible" :role="currentRole" @updated="load" />
    <RoleCreateDialog v-model="createVisible" @saved="load" />
    <RoleEditDialog v-model="editVisible" :role="editRole" @saved="load" />
  </section>
</template>

<style scoped lang="scss">
.role-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.role-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);
  margin-bottom: var(--spacing-md);

  .page-title {
    margin: 0;
  }
}

.role-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.role-page__filter {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  margin-bottom: var(--spacing-md);
}

.role-page__search {
  width: 240px;
}

.role-page__select {
  width: 160px;
}

.role-page__table {
  flex: 1;
}

.role-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  color: var(--color-text);
}
</style>
