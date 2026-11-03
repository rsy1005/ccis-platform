<script setup lang="ts">
import { computed, ref, watch } from 'vue'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  finished: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const scanning = ref(false)
let timer: number | null = null

watch(
  () => props.modelValue,
  (open) => {
    if (!open) {
      stopScan()
    }
  },
)

function stopScan() {
  scanning.value = false
  if (timer !== null) {
    window.clearTimeout(timer)
    timer = null
  }
}

function startScan() {
  if (scanning.value) {
    return
  }
  scanning.value = true
  timer = window.setTimeout(() => {
    stopScan()
    emit('finished')
  }, 1600)
}
</script>

<template>
  <el-dialog v-model="visible" title="证件识别" width="440px" :close-on-click-modal="false">
    <div class="id-scan">
      <div class="id-scan__viewer" :class="{ 'is-scanning': scanning }">
        <div class="id-scan__card">
          <span class="id-scan__card-label">身份证</span>
          <div class="id-scan__card-avatar" />
          <div class="id-scan__card-lines">
            <i />
            <i />
            <i />
          </div>
        </div>
        <span v-if="scanning" class="id-scan__line" />
      </div>
      <p class="id-scan__hint">
        {{ scanning ? '正在识别，请保持证件稳定…' : '请将证件放入框内，点击开始扫描' }}
      </p>
    </div>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="scanning" @click="startScan">开始扫描</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.id-scan__viewer {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 260px;
  overflow: hidden;
  background: #0f172a;
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.id-scan__card {
  position: relative;
  display: flex;
  align-items: center;
  gap: 12px;
  width: 200px;
  height: 128px;
  padding: 12px;
  background: #eef2f7;
  border: 2px dashed #94a3b8;
  border-radius: 8px;
}

.id-scan__card-label {
  position: absolute;
  top: 6px;
  left: 8px;
  font-size: 11px;
  color: #64748b;
}

.id-scan__card-avatar {
  flex: none;
  width: 56px;
  height: 72px;
  background: #cbd5e1;
  border-radius: 4px;
}

.id-scan__card-lines {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;

  i {
    display: block;
    height: 6px;
    background: #cbd5e1;
    border-radius: 3px;

    &:nth-child(2) {
      width: 70%;
    }

    &:nth-child(3) {
      width: 45%;
    }
  }
}

.id-scan__line {
  position: absolute;
  right: 0;
  left: 0;
  height: 2px;
  background: #26d7ff;
  box-shadow: 0 0 10px #26d7ff;
  animation: id-scan-sweep 1.2s ease-in-out infinite alternate;
}

@keyframes id-scan-sweep {
  from {
    top: 18%;
  }

  to {
    top: 82%;
  }
}

.id-scan__hint {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-sm);
  text-align: center;
  color: var(--color-text-secondary);
}
</style>
