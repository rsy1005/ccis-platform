<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { UserRow, UserUpdatePayload } from '@/shared/api/user-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { mobileRule, requiredSelect, requiredText } from '@/constants/validation'
import { ROLE_OPTIONS } from '@/features/system-config/user-management/constants/user-role'
import { updateUser } from '@/shared/api/user-management-api'

interface UserEditForm {
  name: string
  phone: string
  role: string
  dept: string
}

const props = defineProps<{
  modelValue: boolean
  row: UserRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const formRef = ref<FormInstance>()
const form = ref<UserEditForm>({ name: '', phone: '', role: '', dept: '' })
const rules: FormRules<UserEditForm> = {
  name: [requiredText('请输入姓名')],
  phone: [requiredText('请输入手机号'), mobileRule],
  role: [requiredSelect('请选择角色')],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const accountText = computed(() => {
  const row = props.row
  return row ? `${row.name}（${row.username}）` : ''
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const row = props.row
    form.value = row
      ? { name: row.name, phone: row.phone, role: row.role, dept: row.dept }
      : { name: '', phone: '', role: '', dept: '' }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const payload: UserUpdatePayload = {
    name: form.value.name.trim(),
    phone: form.value.phone.trim(),
    role: form.value.role,
    dept: form.value.dept.trim(),
  }
  await updateUser(props.row.id, payload)
  ElMessage.success('用户已更新（演示）')
  emit('updated')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="编辑用户" width="520px" :close-on-click-modal="false">
    <section v-if="accountText" class="edit-info">
      <span class="edit-info__label">编辑对象</span>
      <strong class="edit-info__value">{{ accountText }}</strong>
    </section>

    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="姓名" prop="name">
        <el-input v-model="form.name" placeholder="请输入姓名" clearable />
      </el-form-item>
      <el-form-item label="手机号" prop="phone">
        <el-input v-model="form.phone" placeholder="请输入手机号" clearable />
      </el-form-item>
      <el-form-item label="角色" prop="role">
        <el-select v-model="form.role" class="user-edit-dialog__field" placeholder="请选择角色">
          <el-option
            v-for="item in ROLE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="科室">
        <el-input v-model="form.dept" placeholder="如 急诊科（选填）" clearable />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.user-edit-dialog__field {
  width: 100%;
}

.edit-info {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  padding: var(--spacing-sm) var(--spacing-md);
  margin-bottom: var(--spacing-md);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);

  &__label {
    flex-shrink: 0;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }

  &__value {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }
}
</style>
