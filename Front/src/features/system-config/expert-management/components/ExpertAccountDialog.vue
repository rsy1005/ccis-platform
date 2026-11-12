<!-- 通用组件 专家账号管理弹窗 · 展示登录账号 / 启用禁用切换 / 重置密码（密码仅提交，不回显） -->
<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { ExpertRow } from '@/shared/api/expert-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredText } from '@/constants/validation'
import {
  resetExpertPassword,
  toggleExpertAccountEnabled,
} from '@/shared/api/expert-management-api'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  row: ExpertRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  changed: []
}>()

const formRef = ref<FormInstance>()
const password = ref('')
const rules: FormRules<{ password: string }> = {
  password: [
    requiredText('请输入新密码'),
    { trigger: 'blur', min: 6, max: 32, message: '密码长度 6-32 位' },
  ],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const account = computed(() => props.row?.account ?? null)

const enabledText = computed(() => (account.value?.enabled ? '已启用' : '已禁用'))

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    password.value = ''
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleToggleEnabled() {
  if (!props.row || !account.value) {
    return
  }
  const next = !account.value.enabled
  await toggleExpertAccountEnabled(props.row.id, next)
  ElMessage.success(next ? '账号已启用（演示）' : '账号已禁用（演示）')
  emit('changed')
  visible.value = false
}

async function handleResetPassword() {
  if (!formRef.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  await resetExpertPassword(props.row.id, password.value)
  ElMessage.success('密码已重置（演示，存储为加密摘要）')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="账号管理" width="480px" :close-on-click-modal="false">
    <el-descriptions v-if="row" :column="1" border>
      <el-descriptions-item label="专家">{{ row.name }}（{{ row.dept || '未填科室' }}）</el-descriptions-item>
      <el-descriptions-item label="登录账号">
        {{ account?.username ?? '未开通' }}
      </el-descriptions-item>
      <el-descriptions-item label="账号状态">
        {{ enabledText }}
        <el-button
          v-if="account"
          class="account-dialog__toggle"
          link
          :type="account.enabled ? 'danger' : 'success'"
          size="small"
          @click="handleToggleEnabled"
        >
          {{ account.enabled ? '禁用账号' : '启用账号' }}
        </el-button>
      </el-descriptions-item>
      <el-descriptions-item v-if="account" label="开通时间">
        {{ formatDate(account.createdAt, 'YYYY-MM-DD HH:mm') }}
      </el-descriptions-item>
    </el-descriptions>

    <section v-if="account" class="account-dialog__reset">
      <h3 class="account-dialog__title">重置密码</h3>
      <el-form ref="formRef" :model="{ password }" :rules="rules" label-width="88px">
        <el-form-item label="新密码" prop="password">
          <el-input
            v-model="password"
            type="password"
            show-password
            placeholder="6-32 位，重置后请通知专家"
          />
        </el-form-item>
        <el-form-item label-width="88px">
          <el-button type="primary" @click="handleResetPassword">确认重置</el-button>
        </el-form-item>
      </el-form>
    </section>
    <p v-else class="account-dialog__empty">该专家暂无登录账号。</p>
  </el-dialog>
</template>

<style scoped lang="scss">
.account-dialog__toggle {
  margin-left: var(--spacing-sm);
}

.account-dialog__reset {
  margin-top: var(--spacing-md);
}

.account-dialog__title {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.account-dialog__empty {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-sm);
  color: var(--el-text-color-secondary);
}
</style>
