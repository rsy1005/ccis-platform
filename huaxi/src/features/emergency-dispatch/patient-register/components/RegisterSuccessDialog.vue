<script setup lang="ts">
import { CircleCheckFilled } from '@element-plus/icons-vue'
import { computed } from 'vue'

const props = defineProps<{
  modelValue: boolean
  patientName: string
  patientNo: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  invite: []
  finish: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
</script>

<template>
  <el-dialog
    v-model="visible"
    class="register-success"
    title="登记成功"
    width="460px"
    :show-close="false"
    :close-on-click-modal="false"
    :close-on-press-escape="false"
  >
    <div class="register-success__body">
      <el-icon class="register-success__icon"><CircleCheckFilled /></el-icon>
      <p class="register-success__title">患者 {{ patientName }} 已登记</p>
      <p class="register-success__no">患者编号：{{ patientNo }}</p>
      <p class="register-success__hint">可向患者或家属发送会诊邀请短信，进入院前远程会诊。</p>
    </div>

    <template #footer>
      <el-button @click="emit('finish')">返回患者列表</el-button>
      <el-button type="primary" @click="emit('invite')">发送会诊邀请短信</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.register-success__body {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: var(--spacing-md) 0;
  text-align: center;
}

.register-success__icon {
  font-size: 48px;
  color: var(--color-success);
}

.register-success__title {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-text);
}

.register-success__no {
  margin: var(--spacing-xs) 0 0;
  font-size: var(--font-size-base);
  color: var(--color-text-secondary);
}

.register-success__hint {
  margin: var(--spacing-lg) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.7;
  color: var(--color-text-secondary);
}
</style>
