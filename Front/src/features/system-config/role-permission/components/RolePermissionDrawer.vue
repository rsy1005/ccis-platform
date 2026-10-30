<script setup lang="ts">
import type {
  PermissionItem,
  RolePermissionRow,
} from '@/features/system-config/role-permission/types/role-permission'
import { computed, ref, watch } from 'vue'
import { PERMISSION_MODULE_LABELS } from '@/mocks/role-permission-mock'
import { fetchRolePermissionDetail } from '@/shared/api/role-permission-api'

interface Props {
  modelValue: boolean
  role: RolePermissionRow | null
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const loading = ref(false)
const allPermissions = ref<PermissionItem[]>([])
const ownedPermissions = ref<string[]>([])

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

/** 按模块分组的权限点，便于按业务域查看 */
const groupedPermissions = computed(() => {
  const groups = new Map<string, { module: string; label: string; items: PermissionItem[] }>()
  allPermissions.value.forEach((item) => {
    const existing = groups.get(item.module)
    if (existing) {
      existing.items.push(item)
      return
    }
    groups.set(item.module, {
      module: item.module,
      label: PERMISSION_MODULE_LABELS[item.module],
      items: [item],
    })
  })
  return [...groups.values()]
})

function isOwned(code: string) {
  return ownedPermissions.value.includes(code)
}

async function load() {
  if (!props.role) {
    return
  }
  loading.value = true
  try {
    const detail = await fetchRolePermissionDetail(props.role.id)
    allPermissions.value = detail.allPermissions
    ownedPermissions.value = detail.role.permissions
  } finally {
    loading.value = false
  }
}

watch(
  () => props.modelValue,
  (value) => {
    if (value) {
      void load()
    }
  },
)
</script>

<template>
  <el-drawer v-model="visible" title="角色权限详情" size="560px">
    <div v-loading="loading" class="role-detail">
      <template v-if="role">
        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="角色编码">{{ role.code }}</el-descriptions-item>
          <el-descriptions-item label="角色名称">{{ role.name }}</el-descriptions-item>
          <el-descriptions-item label="用户数">{{ role.userCount }}</el-descriptions-item>
          <el-descriptions-item label="更新时间">{{ role.updatedAt }}</el-descriptions-item>
          <el-descriptions-item label="角色职责" :span="2">
            {{ role.description }}
          </el-descriptions-item>
        </el-descriptions>

        <section v-for="group in groupedPermissions" :key="group.module" class="perm-group">
          <h3 class="perm-group__title">{{ group.label }}</h3>
          <ul class="perm-list">
            <li v-for="item in group.items" :key="item.code" class="perm-item">
              <span class="perm-item__name">
                {{ item.name }}
                <span class="perm-item__code">{{ item.code }}</span>
              </span>
              <span class="perm-item__actions">
                <el-tag
                  v-for="action in item.actions"
                  :key="action"
                  size="small"
                  :type="isOwned(item.code) ? 'success' : 'info'"
                  effect="plain"
                >
                  {{ action }}
                </el-tag>
              </span>
            </li>
          </ul>
        </section>

        <p class="role-detail__hint">
          绿色标签表示该角色已获得的操作权限；后端当前仅提供权限查看接口，调整权限需在服务端配置。
        </p>
      </template>
    </div>
  </el-drawer>
</template>

<style scoped lang="scss">
.role-detail {
  min-height: 200px;
}

.perm-group {
  margin-top: 18px;
}

.perm-group__title {
  margin: 0 0 8px;
  padding-left: 8px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  line-height: 1.4;
  border-left: 3px solid var(--color-primary);
}

.perm-list {
  padding: 0;
  margin: 0;
  list-style: none;
}

.perm-item {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 1px dashed var(--color-border);
}

.perm-item__name {
  color: var(--color-text);
  font-size: var(--font-size-sm);
}

.perm-item__code {
  margin-left: 6px;
  color: var(--color-text-placeholder);
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 11px;
}

.perm-item__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  justify-content: flex-end;
}

.role-detail__hint {
  margin: 16px 0 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}
</style>
