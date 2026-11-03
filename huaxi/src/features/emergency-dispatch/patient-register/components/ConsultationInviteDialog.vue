<script setup lang="ts">
import { CircleCheckFilled } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, watch } from 'vue'
import { useConsultationInvite } from '@/features/emergency-dispatch/patient-register/composables/useConsultationInvite'
import { buildConsultationSms } from '@/mocks/patient-register-mock'

const props = defineProps<{
  modelValue: boolean
  patientNo: string
  patientName: string
  defaultPhone: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  closed: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const { phone, sending, result, countdown, phoneValid, canSend, reset, send } =
  useConsultationInvite()

const smsText = computed(() => buildConsultationSms(props.patientNo, props.patientName))

watch(
  () => props.modelValue,
  (value) => {
    if (value) {
      reset(props.defaultPhone)
    }
  },
)

function close() {
  visible.value = false
}

async function handleSend() {
  const sent = await send({ patientNo: props.patientNo, patientName: props.patientName })
  if (sent) {
    ElMessage.success('会诊邀请短信已发送（演示环境，不会真实触达）')
  }
}

function maskPhone(value: string) {
  return value.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2')
}
</script>

<template>
  <el-dialog
    v-model="visible"
    class="invite-dialog"
    title="发送会诊邀请短信"
    width="520px"
    :close-on-click-modal="false"
    @closed="emit('closed')"
  >
    <div class="invite-target">
      <span class="invite-target__name">{{ patientName }}</span>
      <span class="invite-target__no">{{ patientNo }}</span>
    </div>

    <el-alert
      class="invite-demo"
      type="info"
      :closable="false"
      show-icon
      title="演示环境：短信仅模拟发送，不会真实触达患者。"
    />

    <el-form class="invite-form" label-position="top" size="large">
      <el-form-item
        label="接收手机号"
        :error="phone.length > 0 && !phoneValid ? '请输入 11 位手机号' : ''"
      >
        <el-input v-model="phone" maxlength="11" placeholder="请输入接收短信的手机号" clearable />
      </el-form-item>
      <el-form-item label="短信内容预览">
        <div class="sms-preview">{{ smsText }}</div>
        <p class="sms-count">共 {{ smsText.length }} 字</p>
      </el-form-item>
    </el-form>

    <div v-if="result" class="invite-result">
      <el-icon class="invite-result__icon"><CircleCheckFilled /></el-icon>
      <div>
        <p class="invite-result__title">已发送至 {{ maskPhone(result.phone) }}</p>
        <p class="invite-result__meta">
          发送时间 {{ result.sentAt }} · 消息编号 {{ result.messageId }}
        </p>
        <p v-if="countdown > 0" class="invite-result__meta">{{ countdown }} 秒后可重新发送</p>
      </div>
    </div>

    <template #footer>
      <el-button @click="close">{{ result ? '返回患者列表' : '稍后再说' }}</el-button>
      <el-button type="primary" :loading="sending" :disabled="!canSend" @click="handleSend">
        {{ countdown > 0 ? `重新发送（${countdown}s）` : result ? '重新发送' : '发送邀请' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.invite-target {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-md);
}

.invite-target__name {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.invite-target__no {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.invite-demo {
  margin-bottom: var(--spacing-lg);
}

.invite-form :deep(.el-form-item) {
  margin-bottom: var(--spacing-lg);
}

.invite-form :deep(.el-form-item__label) {
  font-size: var(--font-size-base);
  font-weight: 500;
  color: var(--color-text);
}

.sms-preview {
  width: 100%;
  padding: 12px 14px;
  font-size: var(--font-size-base);
  line-height: 1.7;
  color: var(--color-text);
  word-break: break-all;
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
}

.sms-count {
  margin: var(--spacing-xs) 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.invite-result {
  display: flex;
  gap: var(--spacing-sm);
  padding: 12px 14px;
  background: var(--color-success-bg);
  border-radius: var(--border-radius-base);
}

.invite-result__icon {
  flex: none;
  margin-top: 2px;
  font-size: 16px;
  color: var(--color-success);
}

.invite-result__title {
  margin: 0;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-success);
}

.invite-result__meta {
  margin: 4px 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>
