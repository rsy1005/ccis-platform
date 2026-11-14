<script setup lang="ts">
import type {
  PermissionItem,
  RolePermissionRow,
} from '@/features/system-config/role-permission/types/role-permission'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { PERMISSION_MODULE_LABELS } from '@/features/system-config/role-permission/constants/role-permission'
import {
  fetchPermissionOptions,
  fetchRolePermissionDetail,
  saveRolePermissions,
} from '@/shared/api/role-permission-api'
import { useUserStore } from '@/stores/user-store'
import { showActionError } from '@/utils/request'

interface Props {
  modelValue: boolean
  role: RolePermissionRow | null
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const userStore = useUserStore()
/** 仅系统管理员可调整权限 */
const canEdit = computed(() => userStore.profile?.roleCode === 'ADMIN')

const loading = ref(false)
const saving = ref(false)
const allPermissions = ref<PermissionItem[]>([])
const selectedCodes = ref<string[]>([])
const version = ref(0)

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
  return selectedCodes.value.includes(code)
}

/** 保存接口返回 409 表示版本冲突 */
function isVersionConflict(error: unknown) {
  return (
    typeof error === 'object' && error !== null && (error as { status?: number }).status === 409
  )
}

async function load() {
  if (!props.role) {
    return
  }
  loading.value = true
  try {
    // 权限点字典走独立接口（GET /roles/permissions），详情只取角色信息与版本号
    const [detail, permissionOptions] = await Promise.all([
      fetchRolePermissionDetail(props.role.id),
      fetchPermissionOptions(),
    ])
    allPermissions.value = permissionOptions
    selectedCodes.value = [...detail.role.permissions]
    version.value = detail.role.version
  } catch (error) {
    showActionError(error)
  } finally {
    loading.value = false
  }
}

async function handleSave() {
  if (!props.role) {
    return
  }
  try {
    await ElMessageBox.confirm(
      `保存后将全量覆盖「${props.role.name}」的权限，是否继续？`,
      '保存角色权限',
      { confirmButtonText: '保存', cancelButtonText: '取消', type: 'warning' },
    )
  } catch {
    return
  }
  saving.value = true
  try {
    await saveRolePermissions(props.role.id, {
      permissionCodes: selectedCodes.value,
      version: version.value,
    })
    ElMessage.success('角色权限已保存')
    emit('updated')
    await load()
  } catch (error) {
    if (isVersionConflict(error)) {
      ElMessage.warning('权限已被他人修改，请刷新后重试')
      await load()
    } else {
      showActionError(error)
    }
  } finally {
    saving.value = false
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
  <el-drawer v-model="visible" title="角色权限配置" size="560px">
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

        <el-checkbox-group v-model="selectedCodes" class="perm-groups" :disabled="!canEdit">
          <section v-for="group in groupedPermissions" :key="group.module" class="perm-group">
            <h3 class="perm-group__title">{{ group.label }}</h3>
            <ul class="perm-list">
              <li v-for="item in group.items" :key="item.code" class="perm-item">
                <el-checkbox :value="item.code" class="perm-item__check">
                  <span class="perm-item__name">{{ item.name }}</span>
                  <span class="perm-item__code">{{ item.code }}</span>
                </el-checkbox>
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
        </el-checkbox-group>

        <p class="role-detail__hint">
          {{
            canEdit
              ? '保存后全量覆盖该角色权限；若权限已被他人修改，将提示刷新后重试。'
              : '仅系统管理员可调整角色权限。'
          }}
        </p>
      </template>
    </div>

    <template v-if="canEdit" #footer>
      <div class="role-detail__footer">
        <el-button @click="visible = false"> 取消 </el-button>
        <el-button type="primary" :loading="saving" @click="handleSave"> 保存 </el-button>
      </div>
    </template>
  </el-drawer>
</template>

<style scoped lang="scss">
.role-detail {
  min-height: 200px;
}

.perm-groups {
  display: block;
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

.perm-item__check {
  min-width: 0;
  height: auto;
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

.role-detail__footer {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
}
</style>
