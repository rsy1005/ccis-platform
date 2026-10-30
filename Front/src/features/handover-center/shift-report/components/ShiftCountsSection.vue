<script setup lang="ts">
import type { TemplateField } from '@/features/handover-center/constants/handover-templates'
import type { FieldValue } from '@/features/handover-center/types/handover-sheet'
import type { FillRole } from '@/features/handover-center/types/handover-unit'
import { computed } from 'vue'
import ShiftFieldControl from '@/features/handover-center/shift-report/components/ShiftFieldControl.vue'

const props = defineProps<{
  title: string
  fields: TemplateField[]
  values: Record<string, FieldValue>
  role: FillRole
  locked: boolean
}>()

const emit = defineEmits<{
  change: [fieldId: string, value: number | undefined]
  restore: [fieldId: string]
}>()

const EMPTY_VALUE: FieldValue = { value: 0, manual: false }

function isEditable(field: TemplateField) {
  if (props.locked) {
    return false
  }
  if (field.role === 'both') {
    return props.role === 'doctor'
  }
  return props.role === field.role
}

const readonlyHint = computed(() => {
  if (props.locked) {
    return '已锁定，不可修改'
  }
  if (props.role === 'doctor' && props.fields.every((field) => field.role === 'nurse')) {
    return '护理填报'
  }
  if (props.role === 'nurse' && props.fields.every((field) => field.role === 'doctor')) {
    return '医生填报'
  }
  return ''
})
</script>

<template>
  <section class="shift-card" :class="{ 'shift-card--readonly': readonlyHint }">
    <header class="shift-card__head">
      <h2 class="shift-card__title">{{ title }}</h2>
      <el-tooltip v-if="readonlyHint" :content="readonlyHint" placement="top">
        <el-tag size="small" type="info" effect="plain">只读</el-tag>
      </el-tooltip>
    </header>
    <div class="shift-card__grid">
      <ShiftFieldControl
        v-for="field in fields"
        :key="field.id"
        :field="field"
        :value="values[field.id] ?? EMPTY_VALUE"
        :editable="isEditable(field)"
        @change="(value) => emit('change', field.id, value)"
        @restore="emit('restore', field.id)"
      />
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

.shift-card--readonly {
  background: var(--color-bg-muted);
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

.shift-card__grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: var(--spacing-md) var(--spacing-lg);
}
</style>
