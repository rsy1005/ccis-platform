<script setup lang="ts">
import { onUnmounted, ref } from 'vue'
import { setMockOffline } from '@/mocks/patient-register-mock'

const offline = ref(false)

function handleChange(value: string | number | boolean) {
  offline.value = Boolean(value)
  setMockOffline(offline.value)
}

onUnmounted(() => {
  setMockOffline(false)
})
</script>

<template>
  <label class="mock-offline">
    <el-switch :model-value="offline" size="small" @update:model-value="handleChange" />
    <span class="mock-offline__label">模拟断网（演示）</span>
  </label>
</template>

<style scoped lang="scss">
.mock-offline {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  line-height: 1.4;
  color: var(--color-text-secondary);
  cursor: pointer;
  white-space: nowrap;
}

.mock-offline__label {
  user-select: none;
}
</style>
