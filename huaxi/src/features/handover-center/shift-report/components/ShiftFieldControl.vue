<script setup lang="ts">
import type { TemplateField } from '@/features/handover-center/constants/handover-templates'
import type { FieldValue } from '@/features/handover-center/types/handover-sheet'
import { ref, watch } from 'vue'

const props = withDefaults(
  defineProps<{
    field: TemplateField
    value: FieldValue
    editable: boolean
    layout?: 'stack' | 'inline'
  }>(),
  { layout: 'stack' },
)

const emit = defineEmits<{
  change: [value: number | undefined]
  restore: []
}>()

const inner = ref<number | undefined>(numberOf(props.value.value))

watch(
  () => props.value.value,
  (value) => {
    inner.value = numberOf(value)
  },
)

function numberOf(value: number | string | undefined): number | undefined {
  if (typeof value === 'number') {
    return value
  }
  if (value === undefined || value === '') {
    return undefined
  }
  const parsed = Number(value)
  return Number.isFinite(parsed) ? parsed : undefined
}

function handleChange(value: number | undefined) {
  emit('change', value)
}
</script>

<template>
  <div class="shift-field" :class="`shift-field--${layout}`">
    <div class="shift-field__head">
      <span class="shift-field__label">{{ field.label }}</span>
      <el-tag
        v-if="field.auto"
        size="small"
        effect="plain"
        :type="value.manual ? 'warning' : 'info'"
      >
        {{ value.manual ? '手改' : '自动' }}
      </el-tag>
    </div>
    <div class="shift-field__body">
      <el-input-number
        v-model="inner"
        class="shift-field__input"
        :min="0"
        :precision="0"
        :controls="false"
        :disabled="!editable"
        size="small"
        @change="handleChange"
      />
      <span v-if="field.suffix" class="shift-field__suffix">{{ field.suffix }}</span>
      <el-button
        v-if="editable && field.auto && value.manual"
        class="shift-field__restore"
        text
        size="small"
        @click="emit('restore')"
      >
        恢复自动值
      </el-button>
    </div>
    <p v-if="value.manual && value.reason" class="shift-field__reason">
      手改原因：{{ value.reason }}
    </p>
  </div>
</template>

<style scoped lang="scss">
.shift-field {
  min-width: 0;
}

.shift-field--inline {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.shift-field__head {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
}

.shift-field__label {
  overflow: hidden;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shift-field--inline .shift-field__label {
  font-size: var(--font-size-base);
  color: var(--color-text);
}

.shift-field__body {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 6px;
}

.shift-field--inline .shift-field__body {
  margin-top: 0;
}

.shift-field__input {
  flex: 1;
  width: 100%;
}

.shift-field__input :deep(.el-input__wrapper) {
  padding-right: 8px;
  padding-left: 8px;
}

.shift-field__suffix {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.shift-field__restore {
  flex: none;
  padding: 0;
  font-size: var(--font-size-xs);
}

.shift-field__reason {
  margin: 4px 0 0;
  font-size: var(--font-size-xs);
  color: var(--color-warning);
}
</style>
