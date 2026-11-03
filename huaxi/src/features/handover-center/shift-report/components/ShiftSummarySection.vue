<script setup lang="ts">
import type { TemplateField } from '@/features/handover-center/constants/handover-templates'
import type { FieldValue } from '@/features/handover-center/types/handover-sheet'
import ShiftFieldControl from '@/features/handover-center/shift-report/components/ShiftFieldControl.vue'

defineProps<{
  fields: TemplateField[]
  values: Record<string, FieldValue>
  editable: boolean
}>()

const emit = defineEmits<{
  change: [fieldId: string, value: number | undefined]
  restore: [fieldId: string]
}>()

const EMPTY_VALUE: FieldValue = { value: 0, manual: false }
</script>

<template>
  <section class="shift-card">
    <header class="shift-card__head">
      <h2 class="shift-card__title">人数汇总</h2>
      <span class="shift-card__hint">由台账自动汇总，手改需选择原因</span>
    </header>
    <div class="shift-card__grid shift-card__grid--two">
      <ShiftFieldControl
        v-for="field in fields"
        :key="field.id"
        :field="field"
        :value="values[field.id] ?? EMPTY_VALUE"
        :editable="editable"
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

.shift-card__head {
  display: flex;
  align-items: baseline;
  gap: var(--spacing-md);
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

.shift-card__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.shift-card__grid {
  display: grid;
  gap: var(--spacing-md) var(--spacing-xl);
}

.shift-card__grid--two {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

@media (width <= 900px) {
  .shift-card__grid--two {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
