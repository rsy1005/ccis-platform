<script setup lang="ts">
import type { TemplateField } from '@/features/handover-center/constants/handover-templates'
import type { FieldValue } from '@/features/handover-center/types/handover-sheet'

const props = defineProps<{
  title: string
  fields: TemplateField[]
  values: Record<string, FieldValue>
  editable: boolean
  locked: boolean
}>()

const emit = defineEmits<{
  change: [fieldId: string, value: string]
}>()

function textOf(fieldId: string) {
  const raw = props.values[fieldId]?.value
  return typeof raw === 'string' ? raw : ''
}

function placeholderOf(field: TemplateField) {
  return field.required ? '必填，请填写…' : '选填…'
}
</script>

<template>
  <section class="shift-card shift-text">
    <header class="shift-card__head">
      <h2 class="shift-card__title">{{ title }}</h2>
      <el-tag v-if="locked" size="small" type="info" effect="plain">已锁定</el-tag>
    </header>
    <div class="shift-text__list">
      <div v-for="field in fields" :key="field.id" class="shift-text__row">
        <span class="shift-text__label">
          {{ field.label }}
          <el-tag v-if="field.required" size="small" type="warning" effect="plain">必填</el-tag>
        </span>
        <el-input
          :model-value="textOf(field.id)"
          :type="field.multiline ? 'textarea' : 'text'"
          :rows="3"
          :placeholder="placeholderOf(field)"
          :disabled="!editable || locked"
          size="small"
          @update:model-value="(value: string) => emit('change', field.id, value)"
        />
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.shift-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.shift-card__head {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  padding-left: 10px;
  margin-bottom: var(--spacing-md);
  border-left: 3px solid var(--color-primary);
}

.shift-card__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.shift-text__list {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.shift-text__row {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.shift-text__label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}
</style>
