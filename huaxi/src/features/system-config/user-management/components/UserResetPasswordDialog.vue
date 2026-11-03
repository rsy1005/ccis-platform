<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { UserRow } from '@/shared/api/user-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import { resetUserPassword } from '@/shared/api/user-management-api'

interface ResetForm {
  password: string
  confirm: string
}

const props = defineProps<{
  modelValue: boolean
  row: UserRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  reset: []
}>()

const EMPTY_FORM: ResetForm = { password: '', confirm: '' }

const formRef = ref<FormInstance>()
const form = ref<ResetForm>({ ...EMPTY_FORM })
const rules: FormRules<ResetForm> = {
  password: [requiredText('请输入新密码'), { min: 6, message: '密码至少 6 位', trigger: 'blur' }],
  confirm: [requiredText('请再次输入新密码')],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const infoText = computed(() => {
  const row = props.row
  return row ? `${row.name}（${row.username}）` : ''
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = { ...EMPTY_FORM }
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
  if (form.value.password !== form.value.confirm) {
    ElMessage.error('两次输入的密码不一致')
    return
  }
  await resetUserPassword(props.row.id, form.value.password)
  ElMessage.success('密码已重置（演示）')
  emit('reset')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="重置密码" width="440px" :close-on-click-modal="false">
    <section v-if="infoText" class="reset-info">
      <span class="reset-info__label">重置对象</span>
      <strong class="reset-info__value">{{ infoText }}</strong>
    </section>

    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="新密码" prop="password">
        <el-input v-model="form.password" type="password" show-password placeholder="至少 6 位" />
      </el-form-item>
      <el-form-item label="确认密码" prop="confirm">
        <el-input
          v-model="form.confirm"
          type="password"
          show-password
          placeholder="请再次输入新密码"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 确认重置 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.reset-info {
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
