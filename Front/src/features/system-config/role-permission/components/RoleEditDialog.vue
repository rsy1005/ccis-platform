<!-- 模块 系统配置 · 编辑角色弹窗（仅名称/职责，编码不可改） · RolePermissionView.vue 编辑入口 · Props: modelValue, role -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { RolePermissionRow, RoleUpdatePayload } from '@/shared/api/role-permission-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { updateRole } from '@/shared/api/role-permission-api'
import { showActionError } from '@/utils/request'

interface Props {
  modelValue: boolean
  role: RolePermissionRow | null
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const submitting = ref(false)
const form = reactive<RoleUpdatePayload>({ name: '', description: '', version: 0 })

const rules: FormRules<RoleUpdatePayload> = {
  name: [requiredText('请输入角色名称')],
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened || !props.role) {
      return
    }
    form.name = props.role.name
    form.description = props.role.description
    form.version = props.role.version
    void nextTick(() => formRef.value?.clearValidate())
  },
)

function isVersionConflict(error: unknown) {
  return (
    typeof error === 'object' && error !== null && (error as { status?: number }).status === 409
  )
}

async function handleSubmit() {
  if (!formRef.value || !props.role) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  submitting.value = true
  try {
    await updateRole(props.role.id, { ...form })
    ElMessage.success('角色信息已更新')
    emit('saved')
    visible.value = false
  } catch (error) {
    if (isVersionConflict(error)) {
      ElMessage.warning('角色已被他人修改，请刷新后重试')
      emit('saved')
      visible.value = false
    } else {
      showActionError(error)
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="编辑角色" width="520px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="角色编码">
        <el-input :model-value="role?.code" disabled />
      </el-form-item>
      <el-form-item label="角色名称" prop="name">
        <el-input v-model="form.name" maxlength="20" clearable placeholder="2-20 字" />
      </el-form-item>
      <el-form-item label="角色职责">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="3"
          maxlength="200"
          show-word-limit
          placeholder="选填，最长 200 字"
        />
      </el-form-item>
    </el-form>
    <p class="role-edit__hint">角色编码不可修改；权限点调整请通过「查看权限」抽屉保存。</p>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">保存修改</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.role-edit__hint {
  margin: 8px 0 0 88px;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}
</style>
